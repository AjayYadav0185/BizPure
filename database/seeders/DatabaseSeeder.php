<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = Vendor::create([
            'name' => 'AquaPure Water Agency',
            'phone' => '9876543210',
            'upi_id' => 'aquapure@upi',
            'default_jar_price' => 20.00,
            'coin_balance' => 0,
            'is_active' => true,
        ]);

        // Free onboarding: 100 bonus coins.
        app(\App\Services\CoinWalletService::class)->signupBonus($vendor);

        User::create([
            'vendor_id' => $vendor->id,
            'name' => 'Agency Owner',
            'email' => 'owner@aquapure.in',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        User::create([
            'vendor_id' => $vendor->id,
            'name' => 'Rider One',
            'email' => 'rider@aquapure.in',
            'password' => bcrypt('password'),
            'role' => 'delivery_boy',
        ]);

        $area = Area::create([
            'vendor_id' => $vendor->id,
            'name' => 'DLF Phase 3 U-Block',
            'is_active' => true,
        ]);

        Customer::create([
            'vendor_id' => $vendor->id,
            'area_id' => $area->id,
            'name' => 'Rahul Sharma',
            'phone' => '9123456780',
            'address_room' => 'House 12, U-Block',
            'custom_jar_price' => null,
            'current_due_amount' => 60.00,
            'pending_empty_jars' => 3,
            'portal_token' => \Illuminate\Support\Str::uuid(),
            'is_paused' => false,
        ]);

        Customer::create([
            'vendor_id' => $vendor->id,
            'area_id' => $area->id,
            'name' => 'Priya Mehta',
            'phone' => '9123456781',
            'address_room' => 'Flat 4B, U-Block',
            'custom_jar_price' => 22.00,
            'current_due_amount' => 0.00,
            'pending_empty_jars' => 0,
            'portal_token' => \Illuminate\Support\Str::uuid(),
            'is_paused' => true,
            'pause_until' => now()->addDays(2),
        ]);
    }
}

