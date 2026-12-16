<?php

namespace App\Domain\Services;

use App\Domain\Entities\SystemRole;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    private static ?bool $tableExistsCache = null;

    public static function hasTable(): bool
    {
        if (self::$tableExistsCache === null) {
            try {
                self::$tableExistsCache = Schema::hasTable('user_notifications');
            } catch (\Throwable $e) {
                self::$tableExistsCache = false;
            }
        }
        return self::$tableExistsCache;
    }

    public static function syncFollowUpSummary(string $userId, int $pendingCount): void
    {
        if ($userId === '' || $pendingCount <= 0 || !self::hasTable()) {
            return;
        }

        $notifKey = 'followup_incomplete:' . $pendingCount;
        $exists = DB::table('user_notifications')
            ->where('user_id', $userId)
            ->where('notif_key', $notifKey)
            ->exists();

        if (!$exists) {
            DB::table('user_notifications')
                ->where('user_id', $userId)
                ->where('notif_key', 'like', 'followup_incomplete:%')
                ->where('notif_key', '!=', $notifKey)
                ->delete();

            $now = Carbon::now();
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'notif_key' => $notifKey,
                'type' => 'FOLLOW_UP',
                'title' => 'Dokter Perlu Follow-Up SKP',
                'message' => "{$pendingCount} Dokter Obgyn berstatus belum tuntas (Incomplete) butuh follow-up pemenuhan kredit SKP.",
                'action_url' => '/doctors?status=INCOMPLETE',
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public static function notifyAdminsForDoctorEvent(
        string $doctorId,
        string $type,
        string $title,
        string $message,
        string $actionUrl,
        ?string $notifKeyPrefix = null
    ): void {
        if ($doctorId === '' || !self::hasTable()) {
            return;
        }

        $doctor = DB::table('doctors')
            ->select('id', 'assigned_pic_id', 'branch_id')
            ->where('id', $doctorId)
            ->first();
        if (!$doctor) {
            return;
        }

        $recipientIds = DB::table('users')
            ->where('is_active', true)
            ->where(function ($q) use ($doctor) {
                $q->where('role', SystemRole::SUPER_ADMIN->value);
                if (!empty($doctor->assigned_pic_id)) {
                    $q->orWhere('id', $doctor->assigned_pic_id);
                }
                if (!empty($doctor->branch_id)) {
                    $q->orWhere(function ($b) use ($doctor) {
                        $b->where('role', SystemRole::ADMIN_CABANG->value)
                          ->where('branch_id', $doctor->branch_id);
                    });
                }
            })
            ->pluck('id')
            ->unique()
            ->values();

        if ($recipientIds->isEmpty()) {
            return;
        }

        $now = Carbon::now();
        $hasDoctorCol = Schema::hasColumn('user_notifications', 'doctor_id');

        $existingKeys = [];
        if ($notifKeyPrefix !== null) {
            $existingKeys = DB::table('user_notifications')
                ->whereIn('user_id', $recipientIds->map(fn ($id) => (string) $id)->all())
                ->where('notif_key', 'like', $notifKeyPrefix . ':%')
                ->pluck('notif_key')
                ->all();
        }
        $existingKeyLookup = array_flip($existingKeys);

        $rows = [];
        foreach ($recipientIds as $uid) {
            $uidStr = (string) $uid;
            $key = $notifKeyPrefix ? ($notifKeyPrefix . ':' . substr($uidStr, 0, 8)) : null;
            if ($key !== null && isset($existingKeyLookup[$key])) {
                continue;
            }

            $row = [
                'user_id' => $uidStr,
                'notif_key' => $key,
                'type' => strtoupper($type),
                'title' => mb_substr($title, 0, 180),
                'message' => $message,
                'action_url' => mb_substr($actionUrl, 0, 255),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasDoctorCol) {
                $row['doctor_id'] = $doctorId;
            }
            $rows[] = $row;
        }

        if (!empty($rows)) {
            DB::table('user_notifications')->insert($rows);
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, unreadCount: int}
     */
    public static function getHeaderNotifications(string $userId, int $limit = 15): array
    {
        if ($userId === '' || !self::hasTable()) {
            return ['items' => [], 'unreadCount' => 0];
        }

        $rows = DB::table('user_notifications')
            ->where('user_id', $userId)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $unreadCount = (int) DB::table('user_notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $items = $rows->map(function ($row) {
            $timeLabel = 'Baru saja';
            if (!empty($row->created_at)) {
                try {
                    $timeLabel = Carbon::parse($row->created_at)->locale('id')->diffForHumans();
                } catch (\Throwable $e) {
                    $timeLabel = 'Baru saja';
                }
            }

            return [
                'id' => (int) $row->id,
                'type' => (string) ($row->type ?? 'SYSTEM'),
                'title' => (string) ($row->title ?? ''),
                'message' => (string) ($row->message ?? ''),
                'action_url' => (string) ($row->action_url ?? ''),
                'is_unread' => $row->read_at === null,
                'time_label' => $timeLabel,
            ];
        })->all();

        return [
            'items' => $items,
            'unreadCount' => $unreadCount,
        ];
    }

    public static function markAllRead(string $userId): int
    {
        if ($userId === '' || !self::hasTable()) {
            return 0;
        }

        return DB::table('user_notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
    }

    public static function markOneRead(string $userId, int $id): int
    {
        if ($userId === '' || $id <= 0 || !self::hasTable()) {
            return 0;
        }

        DB::table('user_notifications')
            ->where('user_id', $userId)
            ->where('id', $id)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now(), 'updated_at' => Carbon::now()]);

        return (int) DB::table('user_notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }
}
