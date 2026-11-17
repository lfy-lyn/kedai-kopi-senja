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
            'name' => 'ilut',
            'role' => 'manager',
            'no_hp' => '081234567890',
            'password' => '123admin',
        ]);
        User::create([
            'name' => 'kasir1',
            'role' => 'kasir',
            'no_hp' => '081234567891',
            'password' => '123admin',
        ]);
        User::create([
            'name' => 'pelanggan1',
            'role' => 'pelanggan',
            'no_hp' => '081234567892',
            'password' => '123admin',
        ]);
    }
}
