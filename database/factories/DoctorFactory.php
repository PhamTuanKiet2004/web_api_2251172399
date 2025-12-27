<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Doctor>
 */
class DoctorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'full_name' => fake()->name(),
            'phone_number' => fake()->phoneNumber(),
            'specialization' => fake()->randomElement(['Cardiology', 'Dermatology', 'Pediatrics', 'Orthopedics', 'General']),
            'qualification' => 'MD, PhD',
            'experience' => fake()->numberBetween(1, 20),
            'consultation_fee' => fake()->randomFloat(2, 50, 500),
            'rating' => fake()->randomFloat(2, 3, 5),
            'is_active' => true,
        ];
    }
}
