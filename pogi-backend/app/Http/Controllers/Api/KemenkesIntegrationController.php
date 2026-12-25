<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * REST API Integrasi Dua Arah (OpenAPI 3.1) untuk:
 * - Portal PP POGI
 * - LMS Plataran Sehat Kemenkes RI
 * - SATUSEHAT SDMK Kemenkes RI
 */
class KemenkesIntegrationController extends Controller
{
    /**
     * Fail-closed Bearer API Key + optional HMAC-SHA256 webhook signature verification.
     */
    private function authorizePartner(Request $request, bool $verifyWebhookHmac = false): ?JsonResponse
    {
        $expectedKey = trim((string) config('services.kemenkes_api.integration_api_key', ''));
        if ($expectedKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'INTEGRATION_API_KEY belum dikonfigurasi pada server.',
            ], 401);
        }

        $providedKey = trim((string) ($request->bearerToken() ?: $request->header('X-Api-Key', '')));
        if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: API Key integrasi tidak valid.',
            ], 401);
        }

        if ($verifyWebhookHmac) {
            $webhookSecret = trim((string) config('services.kemenkes_api.webhook_secret', ''));
            if ($webhookSecret !== '') {
                $sigHeader = trim((string) $request->header('X-Webhook-Signature', ''));
                $expectedSig = 'sha256=' . hash_hmac('sha256', (string) $request->getContent(), $webhookSecret);
                if ($sigHeader === '' || !hash_equals($expectedSig, $sigHeader)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized: Tanda tangan HMAC-SHA256 webhook tidak valid.',
                    ], 401);
                }
            }
        }

        return null;
    }

    /**
     * Serve raw OpenAPI 3.1 YAML specification.
     */
    public function openapiSpec(): Response
    {
        $path = public_path('openapi/pogi-kemenkes-integration.openapi.yaml');
        if (!is_file($path)) {
            abort(404, 'OpenAPI specification not found.');
        }

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/yaml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /**
     * Interactive OpenAPI 3.1 documentation page (Swagger UI).
     */
    public function docs(): Response
    {
        $specUrl = url('/api/v1/openapi.yaml');
        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>OpenAPI 3.1 — POGI SKP Tracker Integration API</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
  <style>body{margin:0;background:#f8fafc;} .topbar{background:#0f766e !important;}</style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script>
    window.onload = function() {
      SwaggerUIBundle({ url: "{$specUrl}", dom_id: '#swagger-ui', deepLinking: true });
    };
  </script>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function health(Request $request): JsonResponse
    {
        if ($err = $this->authorizePartner($request)) {
            return $err;
        }

        return response()->json([
            'success' => true,
            'service' => 'pogi-skp-tracker-integration',
            'openapi_version' => '3.1.0',
            'regulation_standard' => 'KMK No. HK.01.07/MENKES/1111/2026',
            'timestamp_wib' => Carbon::now('Asia/Jakarta')->toIso8601String(),
        ]);
    }

    public function doctorSkpSummary(Request $request, string $strNumber): JsonResponse
    {
        if ($err = $this->authorizePartner($request)) {
            return $err;
        }

        $doctor = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->whereNull('d.deleted_at')
            ->where('d.str_number', trim($strNumber))
            ->select(
                'd.id',
                'd.npa_pogi',
                'd.full_name',
                'd.str_number',
                'd.sip_number',
                'd.sip_expiry_date',
                'd.status',
                'd.kemenkes_updated_at',
                'b.branch_name'
            )
            ->first();

        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Dokter dengan Nomor STR tersebut tidak ditemukan.',
            ], 404);
        }

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'doctor_id' => $doctor->id,
                'npa_pogi' => $doctor->npa_pogi,
                'full_name' => $doctor->full_name,
                'str_number' => $doctor->str_number,
                'branch_name' => $doctor->branch_name ?? 'PP POGI',
                'sip_number' => $doctor->sip_number,
                'sip_expiry_date' => $doctor->sip_expiry_date ? Carbon::parse($doctor->sip_expiry_date)->toDateString() : null,
                'compliance_status' => $doctor->status,
                'skp_cycle' => $period ? [
                    'start_date' => Carbon::parse($period->start_date)->toDateString(),
                    'end_date' => Carbon::parse($period->end_date)->toDateString(),
                    'target_total_credits' => (float) $period->target_total_credits,
                    'achieved_total_credits' => (float) $period->achieved_total_credits,
                    'domains' => [
                        'pelayanan' => (float) $period->achieved_pelayanan_credits,
                        'pembelajaran' => (float) $period->achieved_pembelajaran_credits,
                        'pengabdian' => (float) $period->achieved_pengabdian_credits,
                    ],
                ] : null,
                'kemenkes_updated_at' => $doctor->kemenkes_updated_at
                    ? Carbon::parse($doctor->kemenkes_updated_at)->timezone('Asia/Jakarta')->toIso8601String()
                    : null,
            ],
        ]);
    }

    public function syncPlataranSehatSkp(Request $request): JsonResponse
    {
        if ($err = $this->authorizePartner($request, true)) {
            return $err;
        }

        $validated = $request->validate([
            'str_number' => 'required|string|max:50',
            'source' => 'nullable|string|in:PLATARAN_SEHAT,SATUSEHAT_SDMK,POGI_CENTRAL',
            'entries' => 'required|array|min:1|max:50',
            'entries.*.external_entry_id' => 'required|string|max:120',
            'entries.*.domain' => 'required|string|in:PELAYANAN,PEMBELAJARAN,PENGABDIAN',
            'entries.*.credits' => 'required|numeric|min:0.5|max:80',
            'entries.*.activity_title' => 'required|string|max:240',
            'entries.*.activity_date' => 'required|date',
            'entries.*.certificate_url' => 'nullable|url|max:500',
        ]);

        $doctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('str_number', trim($validated['str_number']))
            ->first();

        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Dokter dengan Nomor STR tersebut tidak ditemukan.',
            ], 404);
        }

        $period = DB::table('doctor_skp_periods')
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->first();

        if (!$period) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus SKP aktif untuk dokter tersebut belum tersedia.',
            ], 422);
        }

        $now = Carbon::now('Asia/Jakarta');
        $source = (string) ($validated['source'] ?? 'PLATARAN_SEHAT');
        $reg = SkpRegulationSetting::getActiveSettings();
        $syncedCount = 0;
        $skippedDuplicates = 0;
        $achievedTotal = (float) $period->achieved_total_credits;

        DB::transaction(function () use (
            $doctor,
            $period,
            $validated,
            $source,
            $now,
            $reg,
            &$syncedCount,
            &$skippedDuplicates,
            &$achievedTotal
        ) {
            $addPel = 0.0;
            $addPemb = 0.0;
            $addPeng = 0.0;

            foreach ($validated['entries'] as $entry) {
                $extId = trim((string) $entry['external_entry_id']);
                $refKey = mb_strimwidth("{$source}:{$extId}", 0, 100, '');

                $exists = DB::table('skp_entries')
                    ->where('doctor_id', $doctor->id)
                    ->where('kemenkes_log_reference', $refKey)
                    ->exists();

                if ($exists) {
                    $skippedDuplicates++;
                    continue;
                }

                $credits = round((float) $entry['credits'], 2);
                $domain = strtoupper((string) $entry['domain']);
                $categoryId = DB::table('event_categories')
                    ->where('domain', $domain)
                    ->value('id')
                    ?: DB::table('event_categories')->value('id');

                DB::table('skp_entries')->insert([
                    'id' => (string) Str::uuid(),
                    'doctor_id' => $doctor->id,
                    'period_id' => $period->id,
                    'category_id' => $categoryId,
                    'domain' => $domain,
                    'title' => trim((string) $entry['activity_title']),
                    'activity_date' => Carbon::parse($entry['activity_date'])->toDateString(),
                    'credit_amount' => $credits,
                    'status' => 'DONE',
                    'verified_at' => $now,
                    'kemenkes_log_reference' => $refKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($domain === 'PELAYANAN') {
                    $addPel += $credits;
                } elseif ($domain === 'PEMBELAJARAN') {
                    $addPemb += $credits;
                } elseif ($domain === 'PENGABDIAN') {
                    $addPeng += $credits;
                }
                $syncedCount++;
            }

            $newPel = round((float) $period->achieved_pelayanan_credits + $addPel, 2);
            $newPemb = round((float) $period->achieved_pembelajaran_credits + $addPemb, 2);
            $newPeng = round((float) $period->achieved_pengabdian_credits + $addPeng, 2);
            $achievedTotal = round($reg->effectiveTotalCredits($newPel, $newPemb, $newPeng), 2);

            DB::table('doctor_skp_periods')->where('id', $period->id)->update([
                'achieved_pelayanan_credits' => $newPel,
                'achieved_pembelajaran_credits' => $newPemb,
                'achieved_pengabdian_credits' => $newPeng,
                'achieved_total_credits' => $achievedTotal,
                'updated_at' => $now,
            ]);

            $targetTotal = max(1.0, (float) ($period->target_total_credits ?: 160));
            DB::table('doctors')->where('id', $doctor->id)->update([
                'status' => $achievedTotal >= $targetTotal ? 'COMPLETE' : $doctor->status,
                'kemenkes_updated_at' => $now,
                'dashboard_updated_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => 'INTEGRATION_PLATARAN_SKP_SYNC',
                'entity_name' => 'doctors',
                'entity_id' => $doctor->id,
                'new_values' => json_encode([
                    'source' => $source,
                    'str_number' => $doctor->str_number,
                    'synced_count' => $syncedCount,
                    'skipped_duplicates' => $skippedDuplicates,
                    'achieved_total_credits' => $achievedTotal,
                ]),
                'user_agent' => 'POGI OpenAPI 3.1 Integration',
                'created_at' => $now,
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'str_number' => $doctor->str_number,
                'synced_count' => $syncedCount,
                'skipped_duplicates' => $skippedDuplicates,
                'achieved_total_credits' => $achievedTotal,
                'kemenkes_updated_at' => $now->toIso8601String(),
            ],
        ]);
    }

    public function syncSatusehatSipStatus(Request $request): JsonResponse
    {
        if ($err = $this->authorizePartner($request, true)) {
            return $err;
        }

        $validated = $request->validate([
            'str_number' => 'required|string|max:50',
            'sip_number' => 'required|string|max:50',
            'sip_expiry_date' => 'required|date',
            'status' => 'nullable|string|in:ACTIVE,EXPIRED,REVOKED',
        ]);

        $doctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where('str_number', trim($validated['str_number']))
            ->first();

        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Dokter dengan Nomor STR tersebut tidak ditemukan.',
            ], 404);
        }

        $now = Carbon::now('Asia/Jakarta');
        $expiryDate = Carbon::parse($validated['sip_expiry_date'])->toDateString();

        DB::transaction(function () use ($doctor, $validated, $expiryDate, $now) {
            DB::table('doctors')->where('id', $doctor->id)->update([
                'sip_number' => trim($validated['sip_number']),
                'sip_expiry_date' => $expiryDate,
                'kemenkes_updated_at' => $now,
                'dashboard_updated_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => 'INTEGRATION_SATUSEHAT_SIP_SYNC',
                'entity_name' => 'doctors',
                'entity_id' => $doctor->id,
                'old_values' => json_encode([
                    'sip_number' => $doctor->sip_number,
                    'sip_expiry_date' => $doctor->sip_expiry_date,
                ]),
                'new_values' => json_encode([
                    'sip_number' => trim($validated['sip_number']),
                    'sip_expiry_date' => $expiryDate,
                    'status' => $validated['status'] ?? 'ACTIVE',
                ]),
                'user_agent' => 'POGI OpenAPI 3.1 Integration',
                'created_at' => $now,
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'str_number' => $doctor->str_number,
                'sip_number' => trim($validated['sip_number']),
                'sip_expiry_date' => $expiryDate,
                'kemenkes_updated_at' => $now->toIso8601String(),
            ],
        ]);
    }

    public function branchesComplianceSummary(Request $request): JsonResponse
    {
        if ($err = $this->authorizePartner($request)) {
            return $err;
        }

        $rows = DB::table('pogi_branches as b')
            ->leftJoin('doctors as d', function ($j) {
                $j->on('b.id', '=', 'd.branch_id')->whereNull('d.deleted_at');
            })
            ->groupBy('b.id', 'b.branch_code', 'b.branch_name')
            ->select(
                'b.id as branch_id',
                'b.branch_code',
                'b.branch_name',
                DB::raw('COUNT(d.id) as total_doctors'),
                DB::raw("SUM(CASE WHEN d.status = 'COMPLETE' THEN 1 ELSE 0 END) as complete_doctors")
            )
            ->orderBy('b.branch_name')
            ->get()
            ->map(function ($r) {
                $total = (int) $r->total_doctors;
                $complete = (int) $r->complete_doctors;
                $incomplete = max(0, $total - $complete);
                return [
                    'branch_id' => (string) $r->branch_id,
                    'branch_code' => (string) $r->branch_code,
                    'branch_name' => (string) $r->branch_name,
                    'total_doctors' => $total,
                    'complete_doctors' => $complete,
                    'incomplete_doctors' => $incomplete,
                    'compliance_rate_percent' => $total > 0 ? round(($complete / $total) * 100, 2) : 0.0,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'total_branches' => $rows->count(),
            'branches' => $rows,
        ]);
    }
}
