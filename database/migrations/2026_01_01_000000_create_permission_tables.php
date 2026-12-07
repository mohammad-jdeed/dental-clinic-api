<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $teams = config('permission.teams');
        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $rolePivotKey = $columns['role_pivot_key'] ?? 'role_id';
        $permissionPivotKey = $columns['permission_pivot_key'] ?? 'permission_id';
        $modelMorphKey = $columns['model_morph_key'] ?? 'model_id';

        Schema::create($tables['permissions'], function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create($tables['roles'], function (Blueprint $table) use ($teams, $columns) {
            $table->bigIncrements('id');
            if ($teams || config('permission.testing')) {
                $table->unsignedBigInteger($columns['team_foreign_key'])->nullable();
                $table->index($columns['team_foreign_key']);
            }
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            if ($teams || config('permission.testing')) {
                $table->unique([$columns['team_foreign_key'], 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        Schema::create($tables['model_has_permissions'], function (Blueprint $table) use ($tables, $columns, $modelMorphKey, $permissionPivotKey, $teams) {
            $table->unsignedBigInteger($permissionPivotKey);
            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type']);
            $table->foreign($permissionPivotKey)->references('id')->on($tables['permissions'])->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columns['team_foreign_key']);
                $table->index($columns['team_foreign_key']);
                $table->primary([$columns['team_foreign_key'], $permissionPivotKey, $modelMorphKey, 'model_type']);
            } else {
                $table->primary([$permissionPivotKey, $modelMorphKey, 'model_type']);
            }
        });

        Schema::create($tables['model_has_roles'], function (Blueprint $table) use ($tables, $columns, $modelMorphKey, $rolePivotKey, $teams) {
            $table->unsignedBigInteger($rolePivotKey);
            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type']);
            $table->foreign($rolePivotKey)->references('id')->on($tables['roles'])->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columns['team_foreign_key']);
                $table->index($columns['team_foreign_key']);
                $table->primary([$columns['team_foreign_key'], $rolePivotKey, $modelMorphKey, 'model_type']);
            } else {
                $table->primary([$rolePivotKey, $modelMorphKey, 'model_type']);
            }
        });

        Schema::create($tables['role_has_permissions'], function (Blueprint $table) use ($tables, $rolePivotKey, $permissionPivotKey) {
            $table->unsignedBigInteger($permissionPivotKey);
            $table->unsignedBigInteger($rolePivotKey);
            $table->foreign($permissionPivotKey)->references('id')->on($tables['permissions'])->cascadeOnDelete();
            $table->foreign($rolePivotKey)->references('id')->on($tables['roles'])->cascadeOnDelete();
            $table->primary([$permissionPivotKey, $rolePivotKey]);
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        Schema::dropIfExists($tables['role_has_permissions']);
        Schema::dropIfExists($tables['model_has_roles']);
        Schema::dropIfExists($tables['model_has_permissions']);
        Schema::dropIfExists($tables['roles']);
        Schema::dropIfExists($tables['permissions']);
    }
};
