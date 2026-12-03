<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RbacRolePermission extends Model
{
    use HasUuids;

    protected $table = 'rbac_role_permissions';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'role_code',
        'permission_id',
        'allowed',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'allowed' => 'boolean',
        ];
    }
}
