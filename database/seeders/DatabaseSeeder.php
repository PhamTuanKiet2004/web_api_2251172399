<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 5 Patients (One hardcoded for demo)
        Patient::factory()->create([
            'email' => 'patient1@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'full_name' => 'Test Patient',
        ]);
        $patients = Patient::factory(4)->create();
        // Merge them for appointments
        $patients->push(Patient::where('email', 'patient1@example.com')->first());

        // 8 Doctors with Schedules
        $doctors = Doctor::factory(8)->create()->each(function ($doctor) {
            DoctorSchedule::factory()->count(7)->state(new Sequence(
                ['day_of_week' => 1],
                ['day_of_week' => 2],
                ['day_of_week' => 3],
                ['day_of_week' => 4],
                ['day_of_week' => 5],
                ['day_of_week' => 6],
                ['day_of_week' => 7],
            ))->create(['doctor_id' => $doctor->id]);
        });

        // 12 Appointments using existing Users
        for ($i = 0; $i < 12; $i++) {
            Appointment::factory()->create([
                'patient_id' => $patients->random()->id,
                'doctor_id' => $doctors->random()->id,
            ]);
        }

        // Create Admin User
        \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);
    }
}
