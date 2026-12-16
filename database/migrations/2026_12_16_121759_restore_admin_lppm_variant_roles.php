<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Decision D4 (2026-12-16): 'admin lppm saintek' and 'admin lppm dekabita'
 * are retained as full Admin LPPM roles. They were removed by a legacy
 * migration on 2026-03-02 while UI code kept referencing them, which
 * produced button-visible-but-403 inconsistencies (WS5). Recreate them
 * with the same permissions as 'admin lppm' on existing databases.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $variantRoles = ['admin lppm saintek', 'admin lppm dekabita'];

    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::where('name', 'admin lppm')->where('guard_name', 'web')->first();

        foreach ($this->variantRoles as $name) {
            $role = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
            );

            if ($admin) {
                foreach ($admin->permissions as $permission) {
                    if (! $role->hasPermissionTo($permission)) {
                        $role->givePermissionTo($permission);
                    }
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::whereIn('name', $this->variantRoles)
            ->where('guard_name', 'web')
            ->each(fn (Role $role) => $role->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
