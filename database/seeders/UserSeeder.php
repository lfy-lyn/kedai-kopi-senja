<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'role' => 'manager',
            'no_hp' => '081234567890',
            'password' => '123admin',
        ]);
        User::create([
            'role' => 'kasir',
            'no_hp' => '081234567891',
            'password' => '123admin',
        ]);
        User::create([
            'role' => 'pelanggan',
            'no_hp' => '081234567892',
            'password' => '123admin',
        ]);
    }
}
