<?php

namespace Tests\Feature\Services;

use App\Models\Vendor;
use App\Models\CoinTransaction;
use App\Services\CoinWalletService;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CoinDeductionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function vendor_starts_with_100_bonus_coins()
    {
        $vendor = Vendor::factory()->create();
        $service = new CoinWalletService();
        $service->signupBonus($vendor);

        $this->assertEquals(100, $vendor->coin_balance);
    }

    /** @test */
    public function coins_deducted_on_order_fulfillment()
    {
        $this->refreshDatabase();

        $vendor = Vendor::factory()->create();
        $service = new CoinWalletService();
        $service->signupBonus($vendor);

        // Should have 100 coins
        $this->assertEquals(100, $vendor->coin_balance);

        // Deduct 2 coins for order fulfillment
        $service->deduct($vendor, 'order_deduction');

        // Should have 98 coins
        $this->assertEquals(98, $vendor->coin_balance);

        // Should have one coin transaction recorded
        $this->assertEquals(1, CoinTransaction::count());
        $txn = CoinTransaction::first();
        $this->assertEquals('order_deduction', $txn->type);
        $this->assertEquals(-2, $txn->coins_change);
        $this->assertEquals(98, $txn->balance_after);
    }

    /** @test */
    public function coins_deducted_on_payment_claim_approval()
    {
        $this->refreshDatabase();

        $vendor = Vendor::factory()->create();
        $service = new CoinWalletService();
        $service->signupBonus($vendor);

        $this->assertEquals(100, $vendor->coin_balance);

        // Simulate a payment claim approval deducting 2 coins
        $service->deduct($vendor, 'payment_deduction');

        $this->assertEquals(98, $vendor->coin_balance);
        $this->assertEquals(1, CoinTransaction::count());
    }

    /** @test */
    public function insufficient_coins_block_deduction()
    {
        $this->refreshDatabase();

        $vendor = Vendor::factory()->create();
        // Start with 0 coins (no signup bonus)
        // Coin balance is 0 by default

        $service = new CoinWalletService();

        // Attempt to deduct 2 coins
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->deduct($vendor, 'order_deduction');

        // Coins should still be 0
        $this->assertEquals(0, $vendor->coin_balance);
        $this->assertEquals(0, CoinTransaction::count());
    }

    /** @test */
    public function recharge_increases_coin_balance()
    {
        $this->refreshDatabase();

        $vendor = Vendor::factory()->create();
        $service = new CoinWalletService();

        $service->recharge($vendor, 50);

        $this->assertEquals(50, $vendor->coin_balance);

        $this->assertEquals(1, CoinTransaction::count());
        $txn = CoinTransaction::first();
        $this->assertEquals('recharge', $txn->type);
        $this->assertEquals(50, $txn->coins_change);
        $this->assertEquals(50, $txn->balance_after);
    }

    /** @test */
    public function multiple_transactions_preserve_balance_order()
    {
        $this->refreshDatabase();

        $vendor = Vendor::factory()->create();
        $service = new CoinWalletService();
        $service->signupBonus($vendor); // 100 coins

        $service->deduct($vendor, 'order_deduction');  // 98
        $service->recharge($vendor, 30);               // 128
        $service->deduct($vendor, 'payment_deduction'); // 126

        $this->assertEquals(126, $vendor->coin_balance);
        $this->assertEquals(3, CoinTransaction::count());
    }
}