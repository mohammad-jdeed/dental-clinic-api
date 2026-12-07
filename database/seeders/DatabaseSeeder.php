<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        $manager = User::updateOrCreate(['email' => 'manager@clinic.test'], [
            'name' => 'Olivia Manager', 'phone' => '0900000001',
            'password' => Hash::make('Password123!'), 'is_active' => true,
        ]);
        $manager->syncRoles(['general_manager']);

        $receptionist = User::updateOrCreate(['email' => 'reception@clinic.test'], [
            'name' => 'Maya Reception', 'phone' => '0900000002',
            'password' => Hash::make('Password123!'), 'is_active' => true,
        ]);
        $receptionist->syncRoles(['receptionist']);

        $doctorOneUser = User::updateOrCreate(['email' => 'doctor1@clinic.test'], [
            'name' => 'Dr. Adam Stone', 'phone' => '0900000003',
            'password' => Hash::make('Password123!'), 'is_active' => true,
        ]);
        $doctorOneUser->syncRoles(['doctor']);

        $doctorTwoUser = User::updateOrCreate(['email' => 'doctor2@clinic.test'], [
            'name' => 'Dr. Sara Lee', 'phone' => '0900000004',
            'password' => Hash::make('Password123!'), 'is_active' => true,
        ]);
        $doctorTwoUser->syncRoles(['doctor']);

        $patients = [];
        foreach ([
            ['Noah Patient', 'patient1@clinic.test', '0900000005', false],
            ['Liam Patient', 'patient2@clinic.test', '0900000006', false],
            ['Emma Restricted', 'patient3@clinic.test', '0900000007', true],
        ] as [$name, $email, $phone, $restricted]) {
            $patient = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => $phone, 'password' => Hash::make('Password123!'),
                'is_active' => true, 'is_restricted' => $restricted,
                'restricted_until' => $restricted ? now()->addDays(14) : null,
            ]);
            $patient->syncRoles(['patient']);
            $patients[] = $patient;
        }

        $orthodontics = Specialty::firstOrCreate(['name' => 'Orthodontics'], ['description' => 'Teeth alignment and braces.']);
        $surgery = Specialty::firstOrCreate(['name' => 'Oral Surgery'], ['description' => 'Oral and maxillofacial surgery.']);
        $implant = Specialty::firstOrCreate(['name' => 'Dental Implants'], ['description' => 'Dental implant treatment.']);
        $endodontics = Specialty::firstOrCreate(['name' => 'Endodontics'], ['description' => 'Root canal treatment.']);

        $doctorOne = Doctor::updateOrCreate(['user_id' => $doctorOneUser->id], [
            'consultation_minutes' => 30, 'bio' => 'General dental and orthodontic care.', 'is_active' => true,
        ]);
        $doctorOne->specialties()->sync([$orthodontics->id, $endodontics->id]);

        $doctorTwo = Doctor::updateOrCreate(['user_id' => $doctorTwoUser->id], [
            'consultation_minutes' => 45, 'bio' => 'Oral surgery and implant care.', 'is_active' => true,
        ]);
        $doctorTwo->specialties()->sync([$surgery->id, $implant->id]);

        foreach ([0, 2, 4] as $day) {
            $doctorOne->schedules()->updateOrCreate(['day_of_week' => $day], [
                'start_time' => '10:00', 'end_time' => '16:00', 'is_active' => true,
            ]);
        }

        foreach ([1, 3, 5] as $day) {
            $doctorTwo->schedules()->updateOrCreate(['day_of_week' => $day], [
                'start_time' => '09:00', 'end_time' => '15:00', 'is_active' => true,
            ]);
        }
    }
}
