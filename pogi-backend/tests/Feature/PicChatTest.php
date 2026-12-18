<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PicChatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guided_chat_enforces_mandatory_topic_and_service_then_routes_to_pic_with_rbac_isolation(): void
    {
        $superAdmin = User::where('role', 'SUPER_ADMIN')->firstOrFail();
        $adminPusat = User::where('role', 'ADMIN_PUSAT')->firstOrFail();
        $picUsers = User::where('role', 'ADMIN_POGI')->limit(2)->get();
        $this->assertGreaterThanOrEqual(1, $picUsers->count());
        $assignedPic = $picUsers->first();

        $doctor = DB::table('doctors')->whereNull('deleted_at')->first();
        $this->assertNotNull($doctor);

        $docUserId = (string) Str::uuid();
        $docEmail = 'chat.doc.' . Str::random(6) . '@pogi.or.id';
        DB::table('users')->insert([
            'id' => $docUserId,
            'role' => 'DOKTER',
            'full_name' => $doctor->full_name,
            'email' => $docEmail,
            'password_hash' => Hash::make('DokterChat2026!'),
            'is_active' => true,
            'account_status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('doctors')->where('id', $doctor->id)->update([
            'user_id' => $docUserId,
            'assigned_pic_id' => $assignedPic->id,
        ]);
        $docUser = User::findOrFail($docUserId);

        // 1. Catalog & floating widget render for doctor
        $this->actingAs($docUser)->get('/portal/skp')
            ->assertStatus(200)
            ->assertSee('doctorFloatingChatRoot', false)
            ->assertSee('Tanya PIC POGI');

        $this->actingAs($docUser)->getJson('/chat/catalog')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'topics');

        // 2. Reject starting chat without mandatory topic & service choice
        $this->actingAs($docUser)->postJson('/chat/threads', [
            'message' => 'Halo dok saya mau tanya langsung tanpa pilih topik',
        ])->assertStatus(422);

        // 3. Reject invalid topic/service combination
        $this->actingAs($docUser)->postJson('/chat/threads', [
            'topic_code' => 'INVALID',
            'service_code' => 'NONE',
            'message' => 'Halo saya mau tanya',
        ])->assertStatus(422);

        // 4. Create guided chat thread -> routed to assigned PIC with polite system context
        $createRes = $this->actingAs($docUser)->postJson('/chat/threads', [
            'topic_code' => 'SIP',
            'service_code' => 'SIP_RENEWAL',
            'message' => 'Selamat siang, mohon dibantu pengecekan berkas perpanjangan SIP saya.',
        ]);
        $createRes->assertStatus(201)->assertJsonPath('success', true);
        $threadId = (string) $createRes->json('data.id');
        $this->assertNotEmpty($threadId);

        $this->assertDatabaseHas('pic_chat_threads', [
            'id' => $threadId,
            'doctor_id' => $doctor->id,
            'assigned_pic_id' => $assignedPic->id,
            'topic_code' => 'SIP',
            'service_code' => 'SIP_RENEWAL',
            'unread_for_pic' => 1,
        ]);

        // 5. Assigned PIC reads thread -> unread resets, then sends polite reply -> unread_for_doctor becomes 1
        $this->actingAs($assignedPic)->get('/chat')->assertStatus(200)->assertSee('Inbox Konsultasi Dokter');
        $this->actingAs($assignedPic)->getJson("/chat/threads/{$threadId}/messages")
            ->assertStatus(200)
            ->assertJsonPath('thread.can_reply', true)
            ->assertJsonCount(2, 'messages');

        $this->actingAs($assignedPic)->postJson("/chat/threads/{$threadId}/messages", [
            'body' => 'Selamat siang, Dok. Baik, saya segera periksa berkas SIP Anda hari ini.',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->assertDatabaseHas('pic_chat_threads', [
            'id' => $threadId,
            'status' => 'IN_PROGRESS',
            'unread_for_doctor' => 1,
        ]);

        // 6. Privasi ketat: ADMIN_PUSAT dan SUPER_ADMIN (yang bukan PIC terkait) ditolak (403)
        $this->actingAs($adminPusat)->getJson("/chat/threads/{$threadId}/messages")
            ->assertStatus(403);
        $this->actingAs($adminPusat)->postJson("/chat/threads/{$threadId}/messages", [
            'body' => 'Coba balas dari user non-PIC',
        ])->assertStatus(403);
        $this->actingAs($superAdmin)->getJson("/chat/threads/{$threadId}/messages")
            ->assertStatus(403);

        // 7. Another ADMIN_POGI who is NOT the assigned PIC is blocked (403)
        if ($picUsers->count() >= 2) {
            $otherPic = $picUsers->get(1);
            $this->actingAs($otherPic)->getJson("/chat/threads/{$threadId}/messages")->assertStatus(403);
        }

        // 8. Upload lampiran PDF privat oleh dokter -> hanya bisa diakses dokter & PIC terkait
        $fakePdf = \Illuminate\Http\UploadedFile::fake()->create('sertifikat-skp.pdf', 120, 'application/pdf');
        $uploadRes = $this->actingAs($docUser)->post("/chat/threads/{$threadId}/messages", [
            'body' => 'Berikut lampiran sertifikat saya.',
            'attachment' => $fakePdf,
        ], ['Accept' => 'application/json']);
        $uploadRes->assertStatus(201)->assertJsonPath('success', true);
        $attUrl = (string) $uploadRes->json('data.attachment.url');
        $this->assertNotEmpty($attUrl);

        $this->actingAs($assignedPic)->get($attUrl)->assertStatus(200);
        $this->actingAs($superAdmin)->get($attUrl)->assertStatus(403);

        // 9. Mark thread RESOLVED by assigned PIC
        $this->actingAs($assignedPic)->postJson("/chat/threads/{$threadId}/status", [
            'status' => 'RESOLVED',
        ])->assertStatus(200)->assertJsonPath('status', 'RESOLVED');
    }
}
