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

        // View Composer Header: Menghindari query DB langsung di Blade & menerapkan scope role
        View::composer('layouts.header', function ($view) {
            $headerUser = Auth::user() ?? ($view->getData()['user'] ?? null);
            $rawRole = $headerUser?->role ?? 'SUPER_ADMIN';
            $role = $rawRole instanceof SystemRole ? $rawRole->value : strtoupper((string) $rawRole);
            $isDoctor = $headerUser?->isDoctor() ?? in_array($role, ['DOKTER', 'USER_DOKTER'], true);

            if ($isDoctor) {
                $view->with([
                    'notifPendingCount' => 0,
                    'notifTime' => 'Baru saja',
                ]);
                return;
            }

            try {
                $query = DB::table('doctors')
                    ->whereNull('deleted_at')
                    ->where('status', 'INCOMPLETE');
                if ($role === 'ADMIN_CABANG' && !empty($headerUser?->branch_id)) {
                    $query->where('branch_id', $headerUser->branch_id);
                } elseif ($role === 'ADMIN_POGI' && !empty($headerUser?->id)) {
                    $query->where('assigned_pic_id', $headerUser->id);
                }

                $count = (clone $query)->count();
                $latest = (clone $query)->latest('updated_at')->first();
                $notifTime = $latest && $latest->updated_at
                    ? Carbon::parse($latest->updated_at)->diffForHumans()
                    : 'Baru saja';
            } catch (\Throwable) {
                $count = 0;
                $notifTime = 'Baru saja';
            }

            $view->with([
                'notifPendingCount' => $count,
                'notifTime' => $notifTime,
            ]);
        });
    }
}
