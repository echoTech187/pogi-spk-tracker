<?php

namespace App\Http\Controllers;

use App\Support\SchemaColumnCache;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsAppWebhookController extends Controller
{
    /**
     * Webhook 2-arah untuk menerima sertifikat / bukti SKP yang dikirim dokter via WhatsApp
     * dan otomatis memasukkannya ke antrean verifikasi PIC terkait.
     */
    public function intake(Request $request): JsonResponse
    {
        $configuredSecret = trim((string) config('services.whatsapp.webhook_secret', env('WHATSAPP_WEBHOOK_SECRET', '')));
        $providedSecret = trim((string) $request->header('X-Webhook-Secret', $request->input('webhook_secret', '')));

        if ($configuredSecret === '' || !hash_equals($configuredSecret, $providedSecret)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized webhook request.',
            ], 401);
        }

        $validated = $request->validate([
            'from' => 'required|string|max:40',
            'media_url' => 'required|url|max:1000',
            'caption' => 'nullable|string|max:255',
            'domain' => 'nullable|string|in:PEMBELAJARAN,PELAYANAN,PENGABDIAN',
            'credit_amount' => 'nullable|numeric|min:0|max:160',
            'certificate_number' => 'nullable|string|max:120',
        ]);

        $rawDigits = preg_replace('/\D+/', '', (string) $validated['from']);
        if (str_starts_with($rawDigits, '0')) {
            $norm62 = '62' . substr($rawDigits, 1);
            $norm0 = $rawDigits;
        } elseif (str_starts_with($rawDigits, '62')) {
            $norm62 = $rawDigits;
            $norm0 = '0' . substr($rawDigits, 2);
        } else {
            $norm62 = $rawDigits;
            $norm0 = $rawDigits;
        }

        $doctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($norm62, $norm0, $rawDigits) {
                $q->whereRaw("REPLACE(REPLACE(REPLACE(whatsapp_number, '+', ''), '-', ''), ' ', '') IN (?, ?, ?)", [$norm62, $norm0, $rawDigits]);
            })
            ->first();

        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp pengirim belum terdaftar pada profil dokter POGI.',
            ], 404);
        }

        $certNo = trim((string) ($validated['certificate_number'] ?? ''));
        if ($certNo !== '' && SchemaColumnCache::has('doctor_documents', 'certificate_number')) {
            $exists = DB::table('doctor_documents')
                ->where('doctor_id', $doctor->id)
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(TRIM(certificate_number)) = ?', [strtolower($certNo)])
                ->exists();
            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor sertifikat sudah terdaftar sebelumnya.',
                ], 422);
            }
        }

        $now = Carbon::now('Asia/Jakarta');
        $domain = strtoupper((string) ($validated['domain'] ?? 'PEMBELAJARAN'));
        $fileName = trim((string) ($validated['caption'] ?? '')) ?: ('Sertifikat WA ' . $now->format('d M Y H.i'));
        $mediaUrl = trim((string) $validated['media_url']);
        $credits = (float) ($validated['credit_amount'] ?? 0);

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first();

        $category = DB::table('event_categories')->where('domain', $domain)->first()
            ?: DB::table('event_categories')->first();

        $entryId = (string) Str::uuid();
        $docId = (string) Str::uuid();

        DB::transaction(function () use ($doctor, $period, $category, $entryId, $docId, $domain, $fileName, $mediaUrl, $credits, $certNo, $now) {
            DB::table('skp_entries')->insert([
                'id' => $entryId,
                'doctor_id' => $doctor->id,
                'period_id' => $period?->id,
                'category_id' => $category?->id,
                'domain' => $domain,
                'title' => '[WA Intake] ' . $fileName,
                'credit_amount' => $credits,
                'activity_date' => $now->toDateString(),
                'status' => 'SUBMITTED',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $docPayload = [
                'id' => $docId,
                'doctor_id' => $doctor->id,
                'skp_entry_id' => $entryId,
                'document_type' => 'SERTIFIKAT_' . $domain,
                'file_name' => $fileName,
                'google_drive_url' => $mediaUrl,
                'mime_type' => 'application/pdf',
                'storage_bucket' => 'whatsapp-intake',
                'sha256_checksum' => hash('sha256', $mediaUrl),
                'is_verified' => false,
                'uploaded_by_user_id' => $doctor->user_id ?? $doctor->assigned_pic_id,
                'created_at' => $now,
                'deleted_at' => null,
            ];
            if (SchemaColumnCache::has('doctor_documents', 'certificate_number') && $certNo !== '') {
                $docPayload['certificate_number'] = $certNo;
            }
            DB::table('doctor_documents')->insert($docPayload);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $doctor->user_id ?? $doctor->assigned_pic_id,
                'action' => 'WA_BOT_CERTIFICATE_INTAKE',
                'entity_name' => 'doctor_documents',
                'entity_id' => $docId,
                'new_values' => json_encode([
                    'doctor_id' => $doctor->id,
                    'file_name' => $fileName,
                    'domain' => $domain,
                    'certificate_number' => $certNo ?: null,
                ]),
                'created_at' => $now,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Sertifikat dari WhatsApp berhasil masuk antrean verifikasi PIC POGI.',
            'data' => [
                'doctor_id' => $doctor->id,
                'document_id' => $docId,
                'skp_entry_id' => $entryId,
            ],
        ], 201);
    }
}
