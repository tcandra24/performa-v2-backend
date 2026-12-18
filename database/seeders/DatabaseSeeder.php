<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Khusus development: password bawaan factory adalah "password". Ganti di produksi.
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
        ]);

        $admin->assignRole('admin');

        $this->call(DemoDataSeeder::class);
        $this->call(DemoAssessorSeeder::class);
    }
}
