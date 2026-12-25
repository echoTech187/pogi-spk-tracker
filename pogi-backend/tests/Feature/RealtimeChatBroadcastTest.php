<?php

namespace Tests\Feature;

use App\Domain\Chat\GuidedChatCatalog;
use App\Events\PicChatMessageSent;
use App\Events\PicChatThreadUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeChatBroadcastTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sending_pic_chat_message_dispatches_realtime_broadcast_events(): void
    {
        config(['broadcasting.default' => 'reverb']);
        Event::fake([PicChatMessageSent::class, PicChatThreadUpdated::class]);

        $doctorRow = DB::table('doctors')
            ->whereNull('deleted_at')
            ->whereNotNull('user_id')
            ->whereNotNull('assigned_pic_id')
            ->first();
        $this->assertNotNull($doctorRow, 'Test database must contain a doctor linked to both user_id and assigned_pic_id.');

        $doctorUser = User::find($doctorRow->user_id);
        $this->assertNotNull($doctorUser);

        $firstTopic = GuidedChatCatalog::topics()[0];
        $firstService = $firstTopic['services'][0];

        // 1. Doctor creates a guided chat thread -> dispatches PicChatThreadUpdated
        $createRes = $this->actingAs($doctorUser)->postJson('/chat/threads', [
            'topic_code' => $firstTopic['code'],
            'service_code' => $firstService['code'],
            'message' => 'Selamat pagi, mohon cek status verifikasi sertifikat PIT saya.',
        ]);
        $createRes->assertStatus(201)->assertJsonPath('success', true);
        $threadId = (string) $createRes->json('data.id');
        $this->assertNotSame('', $threadId);

        Event::assertDispatched(PicChatThreadUpdated::class, function (PicChatThreadUpdated $event) use ($threadId, $doctorRow) {
            return $event->threadId === $threadId
                && $event->eventType === 'created'
                && in_array((string) $doctorRow->assigned_pic_id, $event->recipientUserIds, true);
        });

        // 2. Doctor sends a follow-up message -> dispatches PicChatMessageSent to thread + assigned PIC channel
        $msgRes = $this->actingAs($doctorUser)->postJson("/chat/threads/{$threadId}/messages", [
            'body' => 'Sudah saya unggah di menu Berkas & Bukti SKP.',
        ]);
        $msgRes->assertStatus(201)->assertJsonPath('success', true);

        Event::assertDispatched(PicChatMessageSent::class, function (PicChatMessageSent $event) use ($threadId, $doctorRow) {
            $channelNames = array_map(fn ($ch) => $ch->name, $event->broadcastOn());
            return $event->threadId === $threadId
                && in_array("private-pic-chat.thread.{$threadId}", $channelNames, true)
                && in_array("private-pic-chat.user.{$doctorRow->assigned_pic_id}", $channelNames, true);
        });
    }

    public function test_private_chat_channel_authorization_enforces_strict_one_on_one_isolation(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-reverb-key',
            'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
            'broadcasting.connections.reverb.app_id' => 'test-reverb-app',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $doctorRow = DB::table('doctors')
            ->whereNull('deleted_at')
            ->whereNotNull('user_id')
            ->whereNotNull('assigned_pic_id')
            ->first();
        $this->assertNotNull($doctorRow);

        $doctorUser = User::find($doctorRow->user_id);
        $picUser = User::find($doctorRow->assigned_pic_id);
        $otherPic = User::where('role', 'ADMIN_POGI')
            ->where('id', '!=', $doctorRow->assigned_pic_id)
            ->first();

        $this->assertNotNull($doctorUser);
        $this->assertNotNull($picUser);

        $firstTopic = GuidedChatCatalog::topics()[0];
        $firstService = $firstTopic['services'][0];

        $createRes = $this->actingAs($doctorUser)->postJson('/chat/threads', [
            'topic_code' => $firstTopic['code'],
            'service_code' => $firstService['code'],
            'message' => 'Mohon bantuan verifikasi berkas SKP saya.',
        ]);
        $createRes->assertStatus(201);
        $threadId = (string) $createRes->json('data.id');
        $channelName = "private-pic-chat.thread.{$threadId}";

        // Owning doctor is authorized
        $this->actingAs($doctorUser)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '12345.67890',
                'channel_name' => $channelName,
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        // Assigned PIC is authorized
        $this->actingAs($picUser)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '12345.67891',
                'channel_name' => $channelName,
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        // Unrelated PIC MUST be denied (403)
        if ($otherPic) {
            $this->actingAs($otherPic)
                ->postJson('/broadcasting/auth', [
                    'socket_id' => '12345.67892',
                    'channel_name' => $channelName,
                ])
                ->assertStatus(403);
        }
    }
}
