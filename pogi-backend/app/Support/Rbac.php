<?php

namespace App\Support;

use App\Application\Services\RbacService;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class Rbac
{
    public static function service(): RbacService
    {
        return app(RbacService::class);
    }

    public static function can(string|array $permissions, ?User $user = null): bool
    {
        $targetUser = $user ?? Auth::user();
        return self::service()->can($targetUser, $permissions);
    }

    public static function permissions(?User $user = null): array
    {
        $targetUser = $user ?? Auth::user();
        return self::service()->getPermissionsForUser($targetUser);
    }

    public static function uiRules(?User $user = null): array
    {
        $targetUser = $user ?? Auth::user();
        return self::service()->getUiRulesForUser($targetUser);
    }

    public static function roleMeta(?User $user = null): array
    {
        $targetUser = $user ?? Auth::user();
        return self::service()->getRoleMetaForUser($targetUser);
    }
}
