<?php

namespace Database\Seeders\Users;

use App\Models\User;
use Database\Seeders\Users\Data\UserSeedData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (UserSeedData::users() as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'email_verified_at' => Carbon::parse('2026-06-01 08:00:00'),
                    'is_admin' => true,
                    'password' => Hash::make('password'),
                    'remember_token' => Str::random(10),
                ],
            );
        }
    }
}
