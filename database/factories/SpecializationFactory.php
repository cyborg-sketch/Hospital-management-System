<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Specialization>
 */
class SpecializationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $medicalSpecialties = [
            'Cardiology', 'Neurology', 'Pediatrics', 'General Surgery',
            'Dermatology', 'Oncology', 'Radiology', 'Psychiatry',
            'Orthopedics', 'Ophthalmology', 'Urology', 'Gastroenterology'
        ];

        return [
            // unique() will ensure Faker doesn't pick the same name twice in one run
            'name' => fake()->unique()->randomElement($medicalSpecialties),
        ];
    }
}
