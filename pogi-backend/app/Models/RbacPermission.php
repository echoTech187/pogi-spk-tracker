<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RbacPermission extends Model
{
    use HasUuids;

    protected $table = 'rbac_permissions';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'key',
        'module',
        'type',
        'label',
        'description',
        'ui_selectors',
        'route_pattern',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'ui_selectors' => 'array',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
