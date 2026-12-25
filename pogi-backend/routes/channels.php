<?php

use App\Domain\Entities\SystemRole;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Broadcast Channels (Laravel Reverb / WebSocket Private Channels)
|--------------------------------------------------------------------------
| Privasi ketat 1-lawan-1:
| - pic-chat.thread.{threadId} hanya dapat diakses oleh Dokter pemilik thread
|   atau Admin PIC pendamping yang ditugaskan pada thread/dokter tersebut.
| - pic-chat.user.{userId} hanya dapat diakses oleh pengguna yang bersangkutan.
*/

Broadcast::channel('pic-chat.user.{userId}', function ($user, string $userId): bool {
    return (string) $user->id === (string) $userId;
});

Broadcast::channel('pic-chat.thread.{threadId}', function ($user, string $threadId): bool {
    $thread = DB::table('pic_chat_threads as t')
        ->join('doctors as d', 't.doctor_id', '=', 'd.id')
        ->where('t.id', $threadId)
        ->select('t.doctor_id', 't.assigned_pic_id', 'd.user_id as doctor_user_id', 'd.assigned_pic_id as doctor_assigned_pic_id')
        ->first();

    if (!$thread) {
        return false;
    }

    $role = $user->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user->role ?? ''));
    if ($role === 'DOKTER') {
        return (string) ($thread->doctor_user_id ?? '') === (string) $user->id;
    }

    return (string) ($thread->assigned_pic_id ?? '') === (string) $user->id
        || (string) ($thread->doctor_assigned_pic_id ?? '') === (string) $user->id;
});
