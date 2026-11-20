<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;


class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['role' => 'manager'],
            [
                'name' => 'manager',
                'password' => '123admin',
            ]
        );

        User::updateOrCreate(
            ['role' => 'kasir'],
            [
                'name' => 'kasir',
                'password' => '123admin',
            ]
        );

        User::updateOrCreate(
            [
                'role' => 'pelanggan',
                'no_hp' => '081234567892',
            ],
            [
                'password' => 'password',
            ]
        );
    }
}
