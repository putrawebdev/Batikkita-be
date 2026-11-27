<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin & user demo (aman dijalankan berulang)
        $admin = User::firstOrNew(['email' => 'admin@batikkita.test']);
        $admin->fill(['name' => 'Admin BatikKita', 'password' => 'Admin12345']);
        $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();

        $demo = User::firstOrNew(['email' => 'user@batikkita.test']);
        $demo->fill(['name' => 'Pengguna Demo', 'password' => 'User12345']);
        $demo->forceFill(['role' => 'user', 'is_active' => true])->save();

        $this->call([
            MotifSeeder::class,
            ColoringTemplateSeeder::class,
            LearningSeeder::class,
            TutorialSeeder::class,
            QuizSeeder::class,
        ]);
    }
}
