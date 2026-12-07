<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'roles.view', 'roles.create', 'roles.update', 'roles.delete', 'roles.assign-permissions',
            'users.assign-roles', 'patients.unrestrict', 'patients.create',
            'specialties.manage', 'doctors.manage',
            'appointments.view-available-times', 'appointments.book', 'appointments.view-own', 'appointments.view-details', 'appointments.view-all',
            'appointments.cancel', 'appointments.view-doctor-schedule',
            'appointments.check-in', 'appointments.mark-no-show',
            'medical-records.view', 'medical-records.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
        }

        $manager = Role::firstOrCreate(['name' => 'general_manager', 'guard_name' => 'api']);
        $receptionist = Role::firstOrCreate(['name' => 'receptionist', 'guard_name' => 'api']);
        $doctor = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'api']);
        $patient = Role::firstOrCreate(['name' => 'patient', 'guard_name' => 'api']);

        $manager->syncPermissions($permissions);
        $receptionist->syncPermissions([
            'patients.create', 'appointments.view-all', 'appointments.view-details', 'appointments.view-available-times', 'appointments.book', 'appointments.cancel',
            'appointments.check-in', 'appointments.mark-no-show',
        ]);
        $doctor->syncPermissions([
            'appointments.view-details', 'appointments.view-doctor-schedule', 'medical-records.view', 'medical-records.manage',
        ]);
        $patient->syncPermissions([
            'appointments.view-available-times', 'appointments.book', 'appointments.view-own', 'appointments.view-details', 'appointments.view-all',
            'appointments.cancel', 'medical-records.view',
        ]);
    }
}
