<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ReportsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['reports.view', 'reports.financial.view'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        Role::where('name', 'admin')->where('guard_name', 'web')->first()?->givePermissionTo([
            'reports.view', 'reports.financial.view',
        ]);
        Role::where('name', 'accountant')->where('guard_name', 'web')->first()?->givePermissionTo([
            'reports.financial.view',
        ]);
    }
}
