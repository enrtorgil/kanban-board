<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['superadmin', 'user'] as $name) {
            Role::findOrCreate($name, 'web');
        }
    }

    public function down(): void
    {
        Role::query()->whereIn('name', ['superadmin', 'user'])->delete();
    }
};
