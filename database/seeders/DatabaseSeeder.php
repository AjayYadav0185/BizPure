<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Customer;
use App\Models\JarInventory;
use App\Models\Product;
use App\Models\ScheduledDelivery;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = Vendor::create([
            'name' => 'AquaPure Water Agency',
            'phone' => '9876543210',
            'email' => 'billing@aquapure.in',
            'upi_id' => 'aquapure@upi',
            'default_jar_price' => 20.00,
            'deposit_per_jar' => 20.00,
            'cutoff_time' => '21:00',
            'ageing_days' => 7,
            'coin_balance' => 0,
            'is_active' => true,
        ]);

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

        Setting::set('coin_price', 10, 'integer');
        Setting::set('min_withdrawal', 50, 'integer');
        Setting::set('coins_per_order', 2, 'integer');
        Setting::set('coins_per_payment_approval', 2, 'integer');
        Setting::set('jar_ageing_days', 7, 'integer');
        Setting::set('deposit_per_jar', 20, 'decimal');
        Setting::set('max_jars_allowed', 10, 'integer');
        Setting::set('cutoff_time', '21:00', 'string');
        Setting::set('holiday_cutoff', 3, 'integer');

        $jar20L = Product::create([
            'vendor_id' => $vendor->id,
            'name' => '20L Jar',
            'price' => 20.00,
            'is_returnable' => true,
            'deposit_amount' => 20.00,
            'is_active' => true,
        ]);

        $bottleCase = Product::create([
            'vendor_id' => $vendor->id,
            'name' => '1L Bottle Case',
            'price' => 80.00,
            'is_returnable' => false,
            'deposit_amount' => 0.00,
            'is_active' => true,
        ]);

        Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Water Dispenser',
            'price' => 3500.00,
            'is_returnable' => false,
            'deposit_amount' => 500.00,
            'is_active' => true,
        ]);

        $area1 = Area::create([
            'vendor_id' => $vendor->id,
            'name' => 'DLF Phase 3, U-Block',
            'is_active' => true,
        ]);

        $area2 = Area::create([
            'vendor_id' => $vendor->id,
            'name' => 'Sector 29, Gurgaon',
            'is_active' => true,
        ]);

        $customers = [
            [
                'name' => 'Rahul Sharma',
                'phone' => '9123456780',
                'area' => $area1,
                'room' => 'House 12, U-Block',
                'custom_price' => null,
                'due' => 60.00,
                'jars' => 3,
                'paused' => false,
            ],
            [
                'name' => 'Priya Mehta',
                'phone' => '9123456781',
                'area' => $area1,
                'room' => 'Flat 4B, U-Block',
                'custom_price' => 22.00,
                'due' => 0.00,
                'jars' => 0,
                'paused' => true,
                'pause_until' => now()->addDays(2),
            ],
            [
                'name' => 'Amit Singh',
                'phone' => '9123456782',
                'area' => $area2,
                'room' => 'Plot 21, Sector 29',
                'custom_price' => null,
                'due' => 140.00,
                'jars' => 6,
                'paused' => false,
            ],
            [
                'name' => 'Sneha Reddy',
                'phone' => '9123456783',
                'area' => $area2,
                'room' => 'Apartment 101',
                'custom_price' => null,
                'due' => 20.00,
                'jars' => 1,
                'paused' => false,
            ],
            [
                'name' => 'Vikram Joshi',
                'phone' => '9123456784',
                'area' => $area1,
                'room' => 'Villa 5',
                'custom_price' => 18.00,
                'due' => 300.00,
                'jars' => 8,
                'paused' => false,
            ],
            [
                'name' => 'Kavita Iyer',
                'phone' => '9123456785',
                'area' => $area2,
                'room' => 'House 7',
                'custom_price' => null,
                'due' => 0.00,
                'jars' => 0,
                'paused' => false,
            ],
        ];

        $customerModels = [];
        foreach ($customers as $c) {
            $customerModels[] = Customer::create([
                'vendor_id' => $vendor->id,
                'area_id' => $c['area']->id,
                'name' => $c['name'],
                'phone' => $c['phone'],
                'address_room' => $c['room'],
                'custom_jar_price' => $c['custom_price'],
                'current_due_amount' => $c['due'],
                'pending_empty_jars' => $c['jars'],
                'max_jars_allowed' => 10,
                'portal_token' => Str::uuid(),
                'is_paused' => $c['paused'],
                'pause_until' => $c['pause_until'] ?? null,
            ]);
        }

        [$rahul, $priya, $amit, $sneha, $vikram, $kavita] = $customerModels;

        \App\Models\CustomerProductPrice::create([
            'vendor_id' => $vendor->id,
            'customer_id' => $sneha->id,
            'product_id' => $jar20L->id,
            'price' => 18.00,
        ]);

        Subscription::create([
            'vendor_id' => $vendor->id,
            'customer_id' => $rahul->id,
            'product_id' => $jar20L->id,
            'quantity_per_delivery' => 2,
            'frequency_type' => 'daily',
            'weekdays' => null,
            'interval_days' => null,
            'monthly_dates' => null,
            'preferred_slot' => 'Morning',
            'start_date' => today(),
            'end_date' => null,
            'status' => 'active',
        ]);

        Subscription::create([
            'vendor_id' => $vendor->id,
            'customer_id' => $amit->id,
            'product_id' => $jar20L->id,
            'quantity_per_delivery' => 1,
            'frequency_type' => 'alternate_days',
            'weekdays' => null,
            'interval_days' => 2,
            'monthly_dates' => null,
            'preferred_slot' => 'Evening',
            'start_date' => today(),
            'end_date' => null,
            'status' => 'active',
        ]);

        Subscription::create([
            'vendor_id' => $vendor->id,
            'customer_id' => $vikram->id,
            'product_id' => $bottleCase->id,
            'quantity_per_delivery' => 1,
            'frequency_type' => 'specific_weekdays',
            'weekdays' => [1, 3, 5],
            'interval_days' => null,
            'monthly_dates' => null,
            'preferred_slot' => 'Morning',
            'start_date' => today(),
            'end_date' => null,
            'status' => 'paused',
            'pause_from' => today(),
            'pause_until' => now()->addDays(5),
        ]);

        JarInventory::create(['vendor_id' => $vendor->id, 'location' => JarInventory::LOCATION_GODOWN, 'quantity' => 40]);
        JarInventory::create(['vendor_id' => $vendor->id, 'location' => JarInventory::LOCATION_ON_VEHICLES, 'quantity' => 10]);
        JarInventory::create(['vendor_id' => $vendor->id, 'location' => JarInventory::LOCATION_DAMAGED, 'quantity' => 2]);
        JarInventory::create(['vendor_id' => $vendor->id, 'location' => JarInventory::LOCATION_LOST_WRITTEN_OFF, 'quantity' => 1]);
        ScheduledDelivery::create([
            'vendor_id' => $vendor->id,
            'subscription_id' => null,
            'customer_id' => $rahul->id,
            'product_id' => $jar20L->id,
            'quantity' => 2,
            'scheduled_date' => \Carbon\Carbon::tomorrow(),
            'preferred_slot' => 'Morning',
            'status' => 'pending',
        ]);

        ScheduledDelivery::create([
            'vendor_id' => $vendor->id,
            'subscription_id' => null,
            'customer_id' => $amit->id,
            'product_id' => $jar20L->id,
            'quantity' => 1,
            'scheduled_date' => \Carbon\Carbon::tomorrow(),
            'preferred_slot' => 'Evening',
            'status' => 'pending',
        ]);

        CoinRechargeRequest::create([
            'vendor_id' => $vendor->id,
            'coins_requested' => 100,
            'amount_paid' => 1000.00,
            'utr' => 'AXIS20240115123456',
            'status' => 'pending',
        ]);

        CustomerOrder::create([
            'vendor_id' => $vendor->id,
            'customer_id' => $kavita->id,
            'product_id' => $jar20L->id,
            'quantity' => 2,
            'preferred_slot' => 'Morning',
            'requested_date' => \Carbon\Carbon::tomorrow(),
            'status' => 'pending',
        ]);
    }
}

