<?php

namespace App\Providers;

use App\Application\Services\RbacService;
use App\Domain\Contracts\DashboardRepositoryInterface;
use App\Infrastructure\Persistence\PogiUserProvider;
use App\Infrastructure\Persistence\Repositories\EloquentDashboardRepository;
use App\Domain\Entities\SystemRole;
use App\Models\User;
use App\Support\Rbac;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RbacService::class, fn () => new RbacService());

        $this->app->bind(
            DashboardRepositoryInterface::class,
            EloquentDashboardRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daftarkan Provider User POGI yang tangguh (Zero-Crash Fallback)
        Auth::provider('pogi-user-provider', function ($app, array $config) {
            return new PogiUserProvider($app['hash'], $config['model'] ?? User::class);
        });

        // Direktif Blade @rbac('permission.key') ... @else ... @endrbac
        Blade::if('rbac', function (string|array $permissions) {
            return Rbac::can($permissions);
        });

        // Inject global active SKP regulation settings & share to layouts and operational views
        View::composer(['layouts.app', 'dashboard', 'doctors', 'doctor-detail'], function ($view) {
            if (!array_key_exists('activeRegulationSettings', $view->getData())) {
                $view->with('activeRegulationSettings', \App\Models\SkpRegulationSetting::getActiveSettings());
            }
        });

        // View Composer Header: Menghindari query DB langsung di Blade & menerapkan scope role fail-closed
        View::composer('layouts.header', function ($view) {
            $headerUser = Auth::user() ?? ($view->getData()['user'] ?? null);
            $scopeService = app(\App\Domain\Services\AccessScopeService::class);
            $scope = $headerUser ? $scopeService->resolveScope($headerUser) : \App\Domain\Services\AccessScopeService::SCOPE_SELF;

            if (!$headerUser || $scope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
                $view->with([
                    'notifPendingCount' => 0,
                    'notifUnreadCount' => 0,
                    'headerNotifications' => [],
                    'notifTime' => 'Baru saja',
                ]);
                return;
            }

            try {
                $scopeKey = match ($scope) {
                    \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL => 'all',
                    \App\Domain\Services\AccessScopeService::SCOPE_BRANCH => (string) ($headerUser->branch_id ?? 'none'),
                    \App\Domain\Services\AccessScopeService::SCOPE_PIC => (string) ($headerUser->id ?? 'none'),
                    default => 'self',
                };
                $cacheTtl = app()->runningUnitTests() ? now() : now()->addSeconds(60);
                $notifStats = \Illuminate\Support\Facades\Cache::remember(
                    "pogi.header_notif.{$scope}.{$scopeKey}",
                    $cacheTtl,
                    function () use ($scopeService, $headerUser) {
                        $query = DB::table('doctors')
                            ->whereNull('deleted_at')
                            ->where('status', 'INCOMPLETE');
                        $scopeService->applyDoctorQueryScope($query, $headerUser);

                        $agg = $query->selectRaw('COUNT(*) as cnt, MAX(updated_at) as latest_at')->first();
                        return [
                            'count' => (int) ($agg->cnt ?? 0),
                            'notifTime' => !empty($agg->latest_at)
                                ? Carbon::parse($agg->latest_at)->diffForHumans()
                                : 'Baru saja',
                        ];
                    }
                );
                $count = (int) ($notifStats['count'] ?? 0);
                $notifTime = (string) ($notifStats['notifTime'] ?? 'Baru saja');
                $userIdStr = (string) ($headerUser->id ?? '');
                try {
                    \App\Domain\Services\NotificationService::syncFollowUpSummary($userIdStr, $count);
                    $notifData = \App\Domain\Services\NotificationService::getHeaderNotifications($userIdStr);
                } catch (\Throwable) {
                    $notifData = ['items' => [], 'unreadCount' => 0];
                }
                if ($count > 0 && empty($notifData['items'])) {
                    $notifData = [
                        'items' => [[
                            'id' => 0,
                            'type' => 'FOLLOW_UP',
                            'title' => 'Dokter Perlu Follow-Up SKP',
                            'message' => "{$count} Dokter Obgyn berstatus belum tuntas (Incomplete) butuh follow-up pemenuhan kredit SKP.",
                            'action_url' => '/doctors?status=INCOMPLETE',
                            'is_unread' => true,
                            'time_label' => $notifTime,
                        ]],
                        'unreadCount' => 1,
                    ];
                }
            } catch (\Throwable) {
                $count = 0;
                $notifTime = 'Baru saja';
                $notifData = ['items' => [], 'unreadCount' => 0];
            }

            $view->with([
                'notifPendingCount' => $count,
                'notifUnreadCount' => (int) ($notifData['unreadCount'] ?? 0),
                'headerNotifications' => $notifData['items'] ?? [],
                'notifTime' => $notifTime,
            ]);
        });
    }
}
