<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

//        User::create([
//            'name' => 'Admin',
//            'email' => 'admin@clinic.com',
//            'password' => Hash::make('admin123'),
//            'role' => UserRole::ADMIN
//        ]);
//
//        User::factory(5)->create();
//
//        User::factory(3)->doctor()->create();

        Doctor::factory(3)->create();
    }
}
