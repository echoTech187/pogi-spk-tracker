<?php

namespace App\Http\Controllers;

use App\Domain\Chat\GuidedChatCatalog;
use App\Domain\Entities\SystemRole;
use App\Domain\Services\AccessScopeService;
use App\Events\PicChatMessageSent;
use App\Events\PicChatThreadUpdated;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PicChatController extends Controller
{
    private function roleString($user): string
    {
        return $user?->role instanceof SystemRole
            ? $user->role->value
            : strtoupper((string) ($user?->role ?? ''));
    }

    private function isDoctorRole($user): bool
    {
        return in_array($this->roleString($user), ['DOKTER', 'USER_DOKTER'], true);
    }

    private function resolveDoctorForUser($user): ?object
    {
        if (!$user) {
            return null;
        }
        $doc = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
            ->whereNull('doctors.deleted_at')
            ->where(function ($q) use ($user) {
                $q->where('doctors.user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(doctors.email) = ?', [strtolower(trim((string) $user->email))]);
                }
            })
            ->select(
                'doctors.*',
                'pogi_branches.branch_name',
                'pic.full_name as assigned_pic_name',
                'pic.email as assigned_pic_email'
            )
            ->first();

        return $doc;
    }

    /**
     * Privasi ketat 1-lawan-1: chat hanya dapat diakses oleh Dokter pemilik thread
     * dan Admin PIC yang ditugaskan kepada dokter tersebut (tidak boleh bocor ke PIC lain / user lain).
     */
    private function canAccessThread($user, object $thread): bool
    {
        if (!$user) {
            return false;
        }
        if ($this->isDoctorRole($user)) {
            $doc = $this->resolveDoctorForUser($user);
            return $doc !== null && (string) $doc->id === (string) $thread->doctor_id;
        }
        if ((string) ($thread->assigned_pic_id ?? '') === (string) $user->id) {
            return true;
        }
        $doc = DB::table('doctors')->where('id', $thread->doctor_id)->whereNull('deleted_at')->first();
        return $doc !== null && (string) ($doc->assigned_pic_id ?? '') === (string) $user->id;
    }

    private function canReplyToThread($user, object $thread): bool
    {
        if (!$this->canAccessThread($user, $thread)) {
            return false;
        }
        return $this->roleString($user) !== 'ADMIN_PUSAT';
    }

    private function notifyAssignedPicOnly(?string $picUserId, string $title, string $message, string $link, string $dedupKey): void
    {
        if (!$picUserId || !\App\Domain\Services\NotificationService::hasTable()) {
            return;
        }
        try {
            $now = Carbon::now('Asia/Jakarta');
            DB::table('notifications')->insertOrIgnore([
                'user_id' => $picUserId,
                'type' => 'CHAT',
                'title' => mb_strimwidth($title, 0, 180, '...'),
                'message' => mb_strimwidth($message, 0, 500, '...'),
                'link' => $link,
                'dedup_key' => $dedupKey . ':' . $picUserId,
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking notification insert
        }
    }

    /**
     * Halaman Inbox Konsultasi Dokter <-> PIC (/chat)
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $role = $this->roleString($user);
        $isDoctor = $this->isDoctorRole($user);
        $doctor = $isDoctor ? $this->resolveDoctorForUser($user) : null;
        $canReply = $role !== 'ADMIN_PUSAT';

        return view('pic-chat', [
            'user' => $user,
            'role' => $role,
            'isDoctor' => $isDoctor,
            'doctor' => $doctor,
            'canReply' => $canReply,
            'topics' => GuidedChatCatalog::topics(),
            'greeting' => GuidedChatCatalog::politeGreeting((string) ($doctor->full_name ?? $user->full_name ?? 'Dokter')),
        ]);
    }

    /**
     * Katalog pertanyaan terpandu (tanpa AI) untuk widget & halaman chat.
     */
    public function catalog(Request $request): JsonResponse
    {
        $user = Auth::user();
        $doctor = $this->isDoctorRole($user) ? $this->resolveDoctorForUser($user) : null;
        $displayName = (string) ($doctor->full_name ?? $user->full_name ?? 'Dokter');

        return response()->json([
            'success' => true,
            'greeting' => GuidedChatCatalog::politeGreeting($displayName),
            'pic_name' => (string) ($doctor->assigned_pic_name ?? 'Admin PIC POGI'),
            'topics' => GuidedChatCatalog::topics(),
        ]);
    }

    private function ensureChatTablesExist(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (!Schema::hasTable('pic_chat_threads')) {
            Schema::create('pic_chat_threads', function (Blueprint $table) {
                $table->char('id', 36)->primary();
                $table->string('ticket_code', 32)->unique();
                $table->char('doctor_id', 36)->index();
                $table->char('assigned_pic_id', 36)->nullable()->index();
                $table->char('branch_id', 36)->nullable()->index();
                $table->string('topic_code', 40);
                $table->string('topic_label', 120);
                $table->string('service_code', 60);
                $table->string('service_label', 160);
                $table->string('status', 20)->default('OPEN')->index();
                $table->unsignedInteger('unread_for_pic')->default(0);
                $table->unsignedInteger('unread_for_doctor')->default(0);
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pic_chat_messages')) {
            Schema::create('pic_chat_messages', function (Blueprint $table) {
                $table->char('id', 36)->primary();
                $table->char('thread_id', 36)->index();
                $table->char('sender_user_id', 36)->nullable();
                $table->string('sender_role', 20);
                $table->string('sender_name', 120);
                $table->text('body');
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_name', 180)->nullable();
                $table->string('attachment_mime', 80)->nullable();
                $table->unsignedInteger('attachment_size')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        } elseif (!Schema::hasColumn('pic_chat_messages', 'attachment_path')) {
            Schema::table('pic_chat_messages', function (Blueprint $table) {
                $table->string('attachment_path', 255)->nullable()->after('body');
                $table->string('attachment_name', 180)->nullable()->after('attachment_path');
                $table->string('attachment_mime', 80)->nullable()->after('attachment_name');
                $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime');
            });
        }
    }

    /**
     * Daftar thread konsultasi terisolasi sesuai peran.
     */
    public function threads(Request $request): JsonResponse
    {
        $this->ensureChatTablesExist();
        $user = Auth::user();
        $role = $this->roleString($user);
        $isDoctor = $this->isDoctorRole($user);

        $query = DB::table('pic_chat_threads as t')
            ->join('doctors as d', 't.doctor_id', '=', 'd.id')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('users as pic', 't.assigned_pic_id', '=', 'pic.id')
            ->whereNull('d.deleted_at')
            ->select(
                't.*',
                'd.full_name as doctor_name',
                'd.str_number as doctor_str',
                'd.status as doctor_skp_status',
                'b.branch_name',
                'pic.full_name as pic_name'
            );

        if ($isDoctor) {
            $doc = $this->resolveDoctorForUser($user);
            if (!$doc) {
                return response()->json(['success' => true, 'threads' => [], 'unread_total' => 0]);
            }
            $query->where('t.doctor_id', $doc->id);
        } else {
            // Privasi ketat: hanya PIC yang ditugaskan pada dokter tersebut yang melihat thread chat
            $query->where(function ($q) use ($user) {
                $q->where('t.assigned_pic_id', $user->id)
                    ->orWhere('d.assigned_pic_id', $user->id);
            });
        }

        $statusFilter = strtoupper(trim((string) $request->query('status', '')));
        if (in_array($statusFilter, ['OPEN', 'IN_PROGRESS', 'RESOLVED'], true)) {
            $query->where('t.status', $statusFilter);
        }

        $rows = $query
            ->orderByDesc('t.last_message_at')
            ->orderByDesc('t.created_at')
            ->limit(100)
            ->get();

        $unreadTotal = 0;
        $formatted = $rows->map(function ($row) use ($isDoctor, &$unreadTotal) {
            $unread = $isDoctor ? (int) $row->unread_for_doctor : (int) $row->unread_for_pic;
            $unreadTotal += $unread;
            return [
                'id' => $row->id,
                'ticket_code' => $row->ticket_code,
                'doctor_id' => $row->doctor_id,
                'doctor_name' => $row->doctor_name,
                'doctor_str' => $row->doctor_str,
                'doctor_skp_status' => $row->doctor_skp_status,
                'branch_name' => $row->branch_name ?? 'Cabang POGI',
                'pic_name' => $row->pic_name ?? 'Admin PIC POGI',
                'topic_code' => $row->topic_code,
                'topic_label' => $row->topic_label,
                'service_code' => $row->service_code,
                'service_label' => $row->service_label,
                'status' => $row->status,
                'unread_count' => $unread,
                'last_message_at' => $row->last_message_at
                    ? Carbon::parse($row->last_message_at)->timezone('Asia/Jakarta')->format('d M Y, H.i') . ' WIB'
                    : '-',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'threads' => $formatted,
            'unread_total' => $unreadTotal,
        ]);
    }

    /**
     * Buat percakapan konsultasi baru setelah dokter memilih topik & layanan wajib.
     */
    public function storeThread(Request $request): JsonResponse
    {
        $this->ensureChatTablesExist();
        $user = Auth::user();
        $role = $this->roleString($user);
        $isDoctor = $this->isDoctorRole($user);

        if (!$isDoctor && $role !== 'SUPER_ADMIN') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Dokter atau Super Admin yang dapat memulai konsultasi terpandu.',
            ], 403);
        }

        $validated = $request->validate([
            'topic_code' => 'required|string|max:40',
            'service_code' => 'required|string|max:60',
            'message' => 'required|string|min:5|max:2000',
            'doctor_id' => 'nullable|string|max:36',
        ], [
            'topic_code.required' => 'Mohon pilih jenis keperluan terlebih dahulu sebelum menghubungi Admin PIC.',
            'service_code.required' => 'Mohon pilih jenis layanan spesifik terlebih dahulu sebelum menghubungi Admin PIC.',
            'message.required' => 'Mohon tuliskan detail singkat pertanyaan Anda agar Admin PIC dapat membantu lebih cepat.',
            'message.min' => 'Mohon tuliskan pesan minimal 5 karakter.',
        ]);

        $resolved = GuidedChatCatalog::resolve($validated['topic_code'], $validated['service_code']);
        if (!$resolved) {
            return response()->json([
                'success' => false,
                'message' => 'Pilihan jenis keperluan atau layanan tidak valid. Silakan pilih dari opsi yang tersedia.',
            ], 422);
        }

        $doctor = $isDoctor
            ? $this->resolveDoctorForUser($user)
            : (!empty($validated['doctor_id'])
                ? DB::table('doctors')
                    ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
                    ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
                    ->where('doctors.id', $validated['doctor_id'])
                    ->whereNull('doctors.deleted_at')
                    ->select('doctors.*', 'pogi_branches.branch_name', 'pic.full_name as assigned_pic_name')
                    ->first()
                : $this->resolveDoctorForUser($user));

        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Profil dokter terkait tidak ditemukan.',
            ], 404);
        }

        $now = Carbon::now('Asia/Jakarta');
        $threadId = (string) Str::uuid();
        $ticketCode = 'CHAT-' . $now->format('Ym') . '-' . strtoupper(Str::random(5));
        $topicLabel = $resolved['topic']['label'];
        $serviceLabel = $resolved['service']['label'];
        $picName = $doctor->assigned_pic_name ?: 'Admin PIC POGI';

        DB::transaction(function () use ($threadId, $ticketCode, $doctor, $resolved, $topicLabel, $serviceLabel, $validated, $user, $now, $picName) {
            DB::table('pic_chat_threads')->insert([
                'id' => $threadId,
                'ticket_code' => $ticketCode,
                'doctor_id' => $doctor->id,
                'assigned_pic_id' => $doctor->assigned_pic_id ?? null,
                'branch_id' => $doctor->branch_id ?? null,
                'topic_code' => $resolved['topic']['code'],
                'topic_label' => $topicLabel,
                'service_code' => $resolved['service']['code'],
                'service_label' => $serviceLabel,
                'status' => 'OPEN',
                'unread_for_pic' => 1,
                'unread_for_doctor' => 0,
                'last_message_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $contextSummary = "Ringkasan Keperluan:\n"
                . "• Dokter: {$doctor->full_name} (STR: " . ($doctor->str_number ?: '-') . ")\n"
                . "• Cabang: " . ($doctor->branch_name ?: 'PP POGI') . "\n"
                . "• Keperluan: {$topicLabel}\n"
                . "• Layanan: {$serviceLabel}\n"
                . "• PIC Tujuan: {$picName}";

            DB::table('pic_chat_messages')->insert([
                [
                    'id' => (string) Str::uuid(),
                    'thread_id' => $threadId,
                    'sender_user_id' => null,
                    'sender_role' => 'SYSTEM',
                    'sender_name' => 'Asisten Layanan POGI',
                    'body' => $contextSummary,
                    'created_at' => $now,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'thread_id' => $threadId,
                    'sender_user_id' => $user->id,
                    'sender_role' => 'DOKTER',
                    'sender_name' => (string) ($doctor->full_name ?: $user->full_name),
                    'body' => trim($validated['message']),
                    'created_at' => $now->copy()->addSecond(),
                ],
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'PIC_CHAT_THREAD_CREATED',
                'entity_name' => 'pic_chat_threads',
                'entity_id' => $threadId,
                'new_values' => json_encode([
                    'ticket_code' => $ticketCode,
                    'doctor_id' => $doctor->id,
                    'topic_code' => $resolved['topic']['code'],
                    'service_code' => $resolved['service']['code'],
                ]),
                'created_at' => $now,
            ]);
        });

        $this->notifyAssignedPicOnly(
            !empty($doctor->assigned_pic_id) ? (string) $doctor->assigned_pic_id : null,
            "Konsultasi Baru ({$ticketCode})",
            ($doctor->full_name ?: $user->full_name) . " mengirim pertanyaan: {$topicLabel} — {$serviceLabel}.",
            '/chat?thread=' . urlencode($threadId),
            "pic_chat:{$threadId}"
        );

        $this->broadcastSafely(new PicChatThreadUpdated(
            threadId: $threadId,
            status: 'OPEN',
            eventType: 'created',
            recipientUserIds: array_values(array_filter([
                !empty($doctor->assigned_pic_id) ? (string) $doctor->assigned_pic_id : null,
                !empty($doctor->user_id) ? (string) $doctor->user_id : null,
            ]))
        ));

        return response()->json([
            'success' => true,
            'message' => "Terima kasih, Dok. Pesan Anda ({$ticketCode}) telah diteruskan ke {$picName}.",
            'data' => [
                'id' => $threadId,
                'ticket_code' => $ticketCode,
                'topic_label' => $topicLabel,
                'service_label' => $serviceLabel,
                'pic_name' => $picName,
            ],
        ], 201);
    }

    /**
     * Ambil riwayat pesan thread & tandai sudah dibaca oleh pihak penerima.
     */
    public function messages(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $thread = DB::table('pic_chat_threads as t')
            ->join('doctors as d', 't.doctor_id', '=', 'd.id')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('users as pic', 't.assigned_pic_id', '=', 'pic.id')
            ->where('t.id', $id)
            ->select(
                't.*',
                'd.full_name as doctor_name',
                'd.str_number as doctor_str',
                'd.status as doctor_skp_status',
                'b.branch_name',
                'pic.full_name as pic_name'
            )
            ->first();

        if (!$thread) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
        }
        if (!$this->canAccessThread($user, $thread)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $isDoctor = $this->isDoctorRole($user);
        if ($isDoctor && (int) $thread->unread_for_doctor > 0) {
            DB::table('pic_chat_threads')->where('id', $id)->update(['unread_for_doctor' => 0]);
        } elseif (!$isDoctor && $this->roleString($user) !== 'ADMIN_PUSAT' && (int) $thread->unread_for_pic > 0) {
            DB::table('pic_chat_threads')->where('id', $id)->update(['unread_for_pic' => 0]);
        }

        $messages = DB::table('pic_chat_messages')
            ->where('thread_id', $id)
            ->orderBy('created_at')
            ->get()
            ->map(function ($m) use ($id) {
                $attachment = null;
                if (!empty($m->attachment_path)) {
                    $mime = (string) ($m->attachment_mime ?? 'application/octet-stream');
                    $attachment = [
                        'url' => "/chat/threads/" . urlencode($id) . "/messages/" . urlencode((string) $m->id) . "/attachment",
                        'name' => (string) ($m->attachment_name ?: basename((string) $m->attachment_path)),
                        'mime' => $mime,
                        'size' => (int) ($m->attachment_size ?? 0),
                        'is_image' => str_starts_with($mime, 'image/'),
                    ];
                }
                return [
                    'id' => $m->id,
                    'sender_role' => $m->sender_role,
                    'sender_name' => $m->sender_name,
                    'body' => $m->body,
                    'attachment' => $attachment,
                    'created_at' => Carbon::parse($m->created_at)->timezone('Asia/Jakarta')->format('d M Y, H.i') . ' WIB',
                ];
            })->values();

        return response()->json([
            'success' => true,
            'thread' => [
                'id' => $thread->id,
                'ticket_code' => $thread->ticket_code,
                'doctor_id' => $thread->doctor_id,
                'doctor_name' => $thread->doctor_name,
                'doctor_str' => $thread->doctor_str,
                'doctor_skp_status' => $thread->doctor_skp_status,
                'branch_name' => $thread->branch_name ?? 'Cabang POGI',
                'pic_name' => $thread->pic_name ?? 'Admin PIC POGI',
                'topic_label' => $thread->topic_label,
                'service_label' => $thread->service_label,
                'status' => $thread->status,
                'can_reply' => $this->canReplyToThread($user, $thread),
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Kirim pesan balasan pada thread konsultasi.
     */
    public function sendMessage(Request $request, string $id): JsonResponse
    {
        $this->ensureChatTablesExist();
        $user = Auth::user();
        $thread = DB::table('pic_chat_threads')->where('id', $id)->first();
        if (!$thread) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
        }
        if (!$this->canReplyToThread($user, $thread)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda tidak memiliki izin membalas percakapan ini.'], 403);
        }

        $validated = $request->validate([
            'body' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ], [
            'attachment.mimes' => 'Format lampiran hanya mendukung PDF, JPG, PNG, atau WEBP.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $bodyText = trim((string) ($validated['body'] ?? ''));
        $file = $request->file('attachment');
        if ($bodyText === '' && !$file) {
            return response()->json([
                'success' => false,
                'message' => 'Tuliskan pesan atau lampirkan dokumen (PDF/Gambar) terlebih dahulu.',
            ], 422);
        }

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;
        $attachmentSize = null;
        if ($file && $file->isValid()) {
            $attachmentPath = Storage::disk('local')->putFile('chat-attachments/' . $id, $file);
            $rawName = preg_replace('/[^\w.\-\s()]/u', '_', (string) $file->getClientOriginalName());
            $attachmentName = mb_strimwidth(trim((string) $rawName) ?: 'lampiran', 0, 180, '');
            $attachmentMime = (string) ($file->getMimeType() ?: 'application/octet-stream');
            $attachmentSize = (int) ($file->getSize() ?: 0);
        }

        $now = Carbon::now('Asia/Jakarta');
        $isDoctor = $this->isDoctorRole($user);
        $senderRole = $isDoctor ? 'DOKTER' : 'PIC';
        $msgId = (string) Str::uuid();

        DB::transaction(function () use ($id, $msgId, $user, $senderRole, $bodyText, $attachmentPath, $attachmentName, $attachmentMime, $attachmentSize, $isDoctor, $now, $thread) {
            DB::table('pic_chat_messages')->insert([
                'id' => $msgId,
                'thread_id' => $id,
                'sender_user_id' => $user->id,
                'sender_role' => $senderRole,
                'sender_name' => (string) ($user->full_name ?: ($isDoctor ? 'Dokter' : 'Admin PIC POGI')),
                'body' => $bodyText,
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'attachment_size' => $attachmentSize,
                'created_at' => $now,
            ]);

            $update = [
                'last_message_at' => $now,
                'updated_at' => $now,
                'status' => $isDoctor ? ($thread->status === 'RESOLVED' ? 'OPEN' : $thread->status) : 'IN_PROGRESS',
            ];
            if ($isDoctor) {
                $update['unread_for_pic'] = DB::raw('unread_for_pic + 1');
            } else {
                $update['unread_for_doctor'] = DB::raw('unread_for_doctor + 1');
            }
            DB::table('pic_chat_threads')->where('id', $id)->update($update);
        });

        if ($isDoctor) {
            $previewSnippet = $bodyText !== '' ? $bodyText : ('Mengirim lampiran: ' . ($attachmentName ?: 'Dokumen'));
            $this->notifyAssignedPicOnly(
                $thread->assigned_pic_id ? (string) $thread->assigned_pic_id : null,
                "Balasan Konsultasi ({$thread->ticket_code})",
                ($user->full_name ?: 'Dokter') . ': ' . mb_strimwidth($previewSnippet, 0, 120, '...'),
                '/chat?thread=' . urlencode($id),
                "pic_chat_msg:{$msgId}"
            );
        }

        $attachmentPayload = $attachmentPath ? [
            'url' => "/chat/threads/" . urlencode($id) . "/messages/" . urlencode($msgId) . "/attachment",
            'name' => $attachmentName,
            'mime' => $attachmentMime,
            'size' => $attachmentSize,
            'is_image' => str_starts_with((string) $attachmentMime, 'image/'),
        ] : null;

        $messagePayload = [
            'id' => $msgId,
            'sender_role' => $senderRole,
            'sender_name' => (string) ($user->full_name ?: 'Admin PIC POGI'),
            'body' => $bodyText,
            'attachment' => $attachmentPayload,
            'created_at' => $now->format('d M Y, H.i') . ' WIB',
        ];

        $recipientUserId = null;
        if ($isDoctor) {
            $recipientUserId = $thread->assigned_pic_id ? (string) $thread->assigned_pic_id : null;
        } else {
            $doctorUserId = DB::table('doctors')->where('id', $thread->doctor_id)->value('user_id');
            $recipientUserId = $doctorUserId ? (string) $doctorUserId : null;
        }
        $this->broadcastSafely(new PicChatMessageSent($id, $messagePayload, $recipientUserId));

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim.',
            'data' => $messagePayload,
        ], 201);
    }

    /**
     * Stream lampiran dokumen chat secara aman (hanya Dokter pemilik thread & PIC terkait).
     */
    public function streamAttachment(Request $request, string $id, string $messageId): BinaryFileResponse|JsonResponse
    {
        $this->ensureChatTablesExist();
        $user = Auth::user();
        $thread = DB::table('pic_chat_threads')->where('id', $id)->first();
        if (!$thread) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
        }
        if (!$this->canAccessThread($user, $thread)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Lampiran bersifat privat untuk Dokter & PIC terkait.'], 403);
        }

        $msg = DB::table('pic_chat_messages')
            ->where('id', $messageId)
            ->where('thread_id', $id)
            ->first();

        if (!$msg || empty($msg->attachment_path) || !Storage::disk('local')->exists((string) $msg->attachment_path)) {
            return response()->json(['success' => false, 'message' => 'File lampiran tidak ditemukan.'], 404);
        }

        $fullPath = Storage::disk('local')->path((string) $msg->attachment_path);
        $mime = (string) ($msg->attachment_mime ?: 'application/octet-stream');
        $safeName = str_replace(['"', "\r", "\n"], '', (string) ($msg->attachment_name ?: basename($fullPath)));

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Tandai percakapan selesai (RESOLVED) atau buka kembali (OPEN).
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $thread = DB::table('pic_chat_threads')->where('id', $id)->first();
        if (!$thread) {
            return response()->json(['success' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
        }
        if (!$this->canReplyToThread($user, $thread)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:OPEN,IN_PROGRESS,RESOLVED',
        ]);

        $now = Carbon::now('Asia/Jakarta');
        DB::table('pic_chat_threads')->where('id', $id)->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'RESOLVED' ? $now : null,
            'updated_at' => $now,
        ]);

        $doctorUserId = DB::table('doctors')->where('id', $thread->doctor_id)->value('user_id');
        $this->broadcastSafely(new PicChatThreadUpdated(
            threadId: $id,
            status: $validated['status'],
            eventType: 'status_changed',
            recipientUserIds: array_values(array_filter([
                $thread->assigned_pic_id ? (string) $thread->assigned_pic_id : null,
                $doctorUserId ? (string) $doctorUserId : null,
            ]))
        ));

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'RESOLVED'
                ? 'Sesi konsultasi ditandai selesai.'
                : 'Sesi konsultasi dibuka kembali.',
            'status' => $validated['status'],
        ]);
    }

    /**
     * Broadcast real-time event secara fail-open agar HTTP chat tidak pernah gagal jika Reverb belum aktif.
     */
    private function broadcastSafely(object $event): void
    {
        $driver = (string) config('broadcasting.default', 'log');
        if (!in_array($driver, ['reverb', 'pusher'], true)) {
            return;
        }

        try {
            broadcast($event);
        } catch (\Throwable $e) {
            Log::warning('Real-time chat broadcast failed; clients will reconcile via polling fallback.', [
                'event' => get_class($event),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
