<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KemenkesIntegrationApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.kemenkes_api.integration_api_key' => 'pogi-partner-api-key-2026',
            'services.kemenkes_api.webhook_secret' => '',
        ]);
    }

    public function test_openapi_spec_and_docs_are_served_cleanly(): void
    {
        $this->get('/api/v1/openapi.yaml')
            ->assertOk()
            ->assertSee('openapi: 3.1.0', false)
            ->assertSee('/api/v1/integration/plataran-sehat/skp-sync', false)
            ->assertSee('/api/v1/integration/satusehat-sdmk/sip-status', false);

        $this->get('/api/v1/docs')
            ->assertOk()
            ->assertSee('SwaggerUIBundle', false);
    }

    public function test_integration_endpoints_enforce_fail_closed_api_key(): void
    {
        $this->getJson('/api/v1/integration/health')->assertStatus(401);

        $this->withToken('wrong-key')
            ->getJson('/api/v1/integration/health')
            ->assertStatus(401);

        $this->withToken('pogi-partner-api-key-2026')
            ->getJson('/api/v1/integration/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('openapi_version', '3.1.0');
    }

    public function test_doctor_skp_summary_and_plataran_sehat_idempotent_sync(): void
    {
        $doctor = DB::table('doctors as d')
            ->join('doctor_skp_periods as p', function ($j) {
                $j->on('d.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('d.deleted_at')
            ->whereNotNull('d.str_number')
            ->select('d.id', 'd.str_number', 'p.achieved_total_credits')
            ->first();
        $this->assertNotNull($doctor);

        // 1. Pull summary by STR
        $this->withToken('pogi-partner-api-key-2026')
            ->getJson('/api/v1/integration/doctors/' . urlencode((string) $doctor->str_number) . '/skp-summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.str_number', $doctor->str_number);

        // 2. Push verified SKP entry from Plataran Sehat (first call syncs 1)
        $payload = [
            'str_number' => $doctor->str_number,
            'source' => 'PLATARAN_SEHAT',
            'entries' => [[
                'external_entry_id' => 'PS-TEST-UNIT-9901',
                'domain' => 'PEMBELAJARAN',
                'credits' => 6.0,
                'activity_title' => 'Simposium PIT POGI Nasional 2026',
                'activity_date' => '2026-08-18',
            ]],
        ];

        $this->withToken('pogi-partner-api-key-2026')
            ->postJson('/api/v1/integration/plataran-sehat/skp-sync', $payload)
            ->assertOk()
            ->assertJsonPath('data.synced_count', 1)
            ->assertJsonPath('data.skipped_duplicates', 0);

        // 3. Re-sending exact same external_entry_id is idempotent (0 synced, 1 skipped)
        $this->withToken('pogi-partner-api-key-2026')
            ->postJson('/api/v1/integration/plataran-sehat/skp-sync', $payload)
            ->assertOk()
            ->assertJsonPath('data.synced_count', 0)
            ->assertJsonPath('data.skipped_duplicates', 1);
    }

    public function test_satusehat_sip_sync_with_hmac_signature_and_branches_compliance(): void
    {
        config(['services.kemenkes_api.webhook_secret' => 'pogi-hmac-secret-2026']);

        $doctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->whereNotNull('str_number')
            ->first();
        $this->assertNotNull($doctor);

        $rawBody = json_encode([
            'str_number' => $doctor->str_number,
            'sip_number' => '503/SIP-SDMK/2026/00777',
            'sip_expiry_date' => '2031-12-31',
            'status' => 'ACTIVE',
        ]);

        // Missing HMAC signature -> 401
        $this->withToken('pogi-partner-api-key-2026')
            ->call('POST', '/api/v1/integration/satusehat-sdmk/sip-status', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ], $rawBody)
            ->assertStatus(401);

        // Valid HMAC signature -> 200 & updates doctor SIP
        $sig = 'sha256=' . hash_hmac('sha256', $rawBody, 'pogi-hmac-secret-2026');
        $this->call('POST', '/api/v1/integration/satusehat-sdmk/sip-status', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer pogi-partner-api-key-2026',
                'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
            ], $rawBody)
            ->assertOk()
            ->assertJsonPath('data.sip_number', '503/SIP-SDMK/2026/00777')
            ->assertJsonPath('data.sip_expiry_date', '2031-12-31');

        // Branches compliance summary
        $this->withToken('pogi-partner-api-key-2026')
            ->getJson('/api/v1/integration/branches/compliance-summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['total_branches', 'branches']);
    }
}
