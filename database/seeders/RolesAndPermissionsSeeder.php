<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Patients
            'patients.view', 'patients.create', 'patients.update', 'patients.delete', 'patients.view-medical-record',
            // Appointments
            'appointments.view', 'appointments.create', 'appointments.update', 'appointments.cancel', 'appointments.manage-status',
            // Doctors and specialties
            'doctors.view', 'doctors.manage', 'specialties.view', 'specialties.manage',
            // Clinical records
            'clinical-encounters.view', 'clinical-encounters.create', 'clinical-encounters.complete',
            'clinical-notes.manage', 'clinical-vitals.manage', 'clinical-diagnoses.manage',
            // Prescriptions and drugs
            'prescriptions.view', 'prescriptions.create', 'prescriptions.issue', 'prescriptions.cancel', 'drugs.view', 'drugs.create',
            // Billing
            'invoices.view', 'invoices.create', 'invoices.issue', 'invoices.cancel', 'payments.create',
            // Services
            'services.view', 'services.manage', 'services.manage-pricing', 'services.view-pricing-history',
            // Audit
            'audit-logs.view',
            // User and access management
            'users.view', 'users.manage', 'users.assign-roles', 'roles.view', 'roles.manage',
            // Practice settings
            'settings.manage',
            // Rooms
            'rooms.view', 'rooms.manage',
            // Reports
            'reports.view', 'reports.financial.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $allPermissions = Permission::query()->where('guard_name', 'web')->get();

        $roles = [
            'admin' => $allPermissions->pluck('name')->all(),
            'doctor' => [
                'patients.view', 'patients.view-medical-record', 'appointments.view', 'appointments.update',
                'clinical-encounters.view', 'clinical-encounters.create', 'clinical-encounters.complete',
                'clinical-notes.manage', 'clinical-vitals.manage', 'clinical-diagnoses.manage',
                'prescriptions.view', 'prescriptions.create', 'prescriptions.issue', 'prescriptions.cancel',
                'drugs.view', 'services.view', 'rooms.view', 'specialties.view',
            ],
            'receptionist' => [
                'patients.view', 'patients.create', 'patients.update', 'appointments.view', 'appointments.create',
                'appointments.update', 'appointments.manage-status', 'doctors.view', 'specialties.view',
                'services.view', 'invoices.view', 'invoices.create', 'payments.create', 'rooms.view',
            ],
            'assistant' => [
                'patients.view', 'appointments.view', 'doctors.view', 'specialties.view', 'services.view', 'rooms.view',
            ],
            'accountant' => [
                'invoices.view', 'invoices.create', 'invoices.issue', 'invoices.cancel', 'payments.create',
                'reports.financial.view',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
