<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Tampilkan agenda acara ilmiah & kategori SKP secara live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $roleStr = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        $branchId = $roleStr === 'ADMIN_CABANG' ? $user->branch_id : null;
        $picUserId = $roleStr === 'ADMIN_POGI' ? $user->id : null;

        $rawEvents = DB::table('skp_events')
            ->leftJoin('event_categories', 'skp_events.category_id', '=', 'event_categories.id')
            ->select(
                'skp_events.*',
                'event_categories.name as category_name',
                'event_categories.domain as category_domain'
            )
            ->orderBy('skp_events.event_date', 'desc')
            ->get();

        $participantRows = DB::table('skp_entries')
            ->join('doctors', 'skp_entries.doctor_id', '=', 'doctors.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->whereNull('doctors.deleted_at')
            ->whereNotNull('skp_entries.event_id')
            ->where('skp_entries.status', 'DONE')
            ->when($branchId, fn($q) => $q->where('doctors.branch_id', $branchId))
            ->when($picUserId, fn($q) => $q->where('doctors.assigned_pic_id', $picUserId))
            ->select(
                'skp_entries.event_id',
                'doctors.id as doctor_id',
                'doctors.full_name as name',
                'doctors.npa_pogi as pogiId',
                'provinces.name as province',
                'institutions.name as institution',
                DB::raw('MAX(skp_entries.credit_amount) as earned_credits')
            )
            ->groupBy(
                'skp_entries.event_id',
                'doctors.id',
                'doctors.full_name',
                'doctors.npa_pogi',
                'provinces.name',
                'institutions.name'
            )
            ->orderBy('doctors.full_name')
            ->get();

        $participantsByEvent = $participantRows->groupBy('event_id');

        $events = $rawEvents->map(function ($e) use ($participantsByEvent) {
            $domain = ucfirst(strtolower($e->category_domain ?: 'Pembelajaran'));
            $evParticipants = $participantsByEvent->get($e->id, collect());
            $doneCount = $evParticipants->count();
            return [
                'id' => (string) $e->id,
                'title' => $e->title,
                'type' => $domain,
                'category' => $e->category_name ?: 'Simposium',
                'credits' => (float) $e->credit_value,
                'creditsDisplay' => (string) $e->credit_value,
                'date' => $e->event_date ? Carbon::parse($e->event_date)->format('d M Y') : '-',
                'venue' => $e->organizer ?: 'PP POGI / Daring',
                'doneCount' => $doneCount,
                'doctors' => "{$doneCount} selesai",
                'participants' => $evParticipants->map(fn($p) => [
                    'id' => (string) $p->doctor_id,
                    'name' => $p->name,
                    'pogiId' => $p->pogiId ? (str_starts_with($p->pogiId, '#') ? $p->pogiId : "#{$p->pogiId}") : ('#POGI-' . substr((string) $p->doctor_id, 0, 8)),
                    'province' => $p->province ?: '-',
                    'institution' => $p->institution ?: 'RS Jejaring POGI',
                    'credits' => (float) $p->earned_credits,
                ])->values()->all(),
            ];
        })->all();

        $categories = DB::table('event_categories')
            ->select('event_categories.*')
            ->selectRaw('(SELECT COUNT(*) FROM skp_events WHERE skp_events.category_id = event_categories.id) as events_count')
            ->orderBy('name')
            ->get();

        $totalEvents = $rawEvents->count();
        $totalSkpCredits = $rawEvents->sum('credit_value');
        $now = Carbon::now()->toDateString();
        $upcomingEvents = $rawEvents->where('event_date', '>=', $now)->count();

        $metrics = [
            'total_events' => $totalEvents,
            'total_credits' => round($totalSkpCredits, 1),
            'upcoming_events' => $upcomingEvents,
            'total_categories' => $categories->count(),
        ];

        $doctors = DB::table('doctors')
            ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
            ->select(
                'doctors.id',
                'doctors.full_name as name',
                'doctors.npa_pogi as pogiId',
                'provinces.name as province',
                'institutions.name as institution'
            )
            ->take(15)
            ->get();

        return view('events', [
            'events' => $events,
            'categories' => $categories,
            'metrics' => $metrics,
            'doctors' => $doctors,
        ]);
    }
}
