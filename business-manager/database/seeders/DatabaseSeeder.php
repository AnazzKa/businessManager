<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create([
            'name' => 'Business Owner',
            'email' => 'owner@business.com',
            'mobile' => '9876543210',
            'password' => Hash::make('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        BusinessSetting::create([
            'id' => Str::uuid(),
            'user_id' => $owner->id,
            'business_name' => 'Al-Noor Electrical & Plumbing',
            'owner_name' => $owner->name,
            'mobile' => '9876543210',
            'email' => 'owner@business.com',
            'address' => '123 Main Road, City Center',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
    }
}
