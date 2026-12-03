<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rbac_roles')) {
            Schema::create('rbac_roles', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('code', 64)->unique();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->string('color', 32)->default('teal');
                $table->boolean('is_system')->default(true);
                $table->boolean('is_locked_full')->default(false);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('rbac_permissions')) {
            Schema::create('rbac_permissions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('key', 120)->unique();
                $table->string('module', 80)->index();
                $table->string('type', 32)->default('BUTTON')->index();
                $table->string('label', 160);
                $table->text('description')->nullable();
                $table->json('ui_selectors')->nullable();
                $table->string('route_pattern', 160)->nullable();
                $table->boolean('is_system')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('rbac_role_permissions')) {
            Schema::create('rbac_role_permissions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('role_code', 64)->index();
                $table->uuid('permission_id');
                $table->boolean('allowed')->default(false);
                $table->string('updated_by', 64)->nullable();
                $table->timestamps();

                $table->unique(['role_code', 'permission_id'], 'rbac_role_perm_unique');
                $table->foreign('permission_id')
                    ->references('id')
                    ->on('rbac_permissions')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rbac_role_permissions');
        Schema::dropIfExists('rbac_permissions');
        Schema::dropIfExists('rbac_roles');
    }
};
