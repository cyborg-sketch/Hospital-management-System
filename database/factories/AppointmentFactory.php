<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'patient_id' => User::factory()->state([
                'role' => 'patient'
            ]),
            'appointment_date' => now()->addDays(rand(1, 10)),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'pending',
        ];
    }
}
