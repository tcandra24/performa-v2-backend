<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class DemoAssessorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Role harus ada sebelum diberikan ke user (aman dijalankan ulang)
        $this->call(RolePermissionSeeder::class);

        // Atasan (Andi, Siti, Budi) dan HR (Eko, lewat grant)
        $assessors = [
            'andi@example.com',
            'siti@example.com',
            'budi@example.com',
            'eko@example.com',
        ];

        // Staf tidak menilai siapa pun
        $others = [
            'dewi@example.com',
            'rina@example.com',
        ];

        foreach (User::query()->whereIn('email', $assessors)->get() as $user) {
            $user->syncRoles(['evaluator']);
        }

        foreach (User::query()->whereIn('email', $others)->get() as $user) {
            $user->syncRoles([]);
        }

        $this->command?->info('Role evaluator (kpi.assess): andi, siti, budi, eko. Tanpa role: dewi, rina.');
    }
}
