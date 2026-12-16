<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\UserInfo;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $admin = User::updateOrCreate(
            ['username' => ''],
            [
                'name' => 'Admin',
                'email' => '',
                'password' => Hash::make(''),
                'user_role' => 'admin',
                'account_status' => 'active',
            ]
        );

       
    }
}