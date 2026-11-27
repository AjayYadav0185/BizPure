<?php

namespace App\Services;

use App\Models\CoinTransaction;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

const COINS_PER_ORDER_OR_PAYMENT = 2;

/**
 * Manages the vendor prepaid coin wallet with atomic database transactions
 * and a ledger entry for every change.
 */
class CoinWalletService
{
    /**
     * Signup bonus: 100 coins credited to a newly onboarded vendor.
     */
    public function signupBonus(Vendor $vendor): CoinTransaction
    {
        return $this->credit($vendor, 100, 'signup_bonus');
    }

    /**
     * Recharge coins added to the wallet.
     */
    public function recharge(Vendor $vendor, int $coins): CoinTransaction
    {
        return $this->credit($vendor, $coins, 'recharge');
    }

    /**
     * Deduct 2 coins for an online QR order fulfillment or payment-claim approval.
     * Throws ValidationException if the vendor has insufficient coins.
     */
    public function deduct(Vendor $vendor, string $type): CoinTransaction
    {
        return $this->debit($vendor, COINS_PER_ORDER_OR_PAYMENT, $type);
    }

    /**
     * @param 'signup_bonus'|'recharge'|'order_deduction'|'payment_deduction' $type
     */
    private function credit(Vendor $vendor, int $coins, string $type): CoinTransaction
    {
        return $this->apply($vendor, $coins, $type);
    }

    /**
     * @param 'signup_bonus'|'recharge'|'order_deduction'|'payment_deduction' $type
     */
    private function debit(Vendor $vendor, int $coins, string $type): CoinTransaction
    {
        return $this->apply($vendor, -$coins, $type);
    }

    /**
     * Atomically update the vendor's coin_balance and append a ledger entry.
     */
    private function apply(Vendor $vendor, int $coinsChange, string $type): CoinTransaction
    {
        return DB::transaction(function () use ($vendor, $coinsChange, $type) {
            // Lock the vendor row to prevent concurrent balance corruption.
            $vendor = Vendor::where('id', $vendor->id)->lockForUpdate()->first();

            $newBalance = (int) $vendor->coin_balance + $coinsChange;

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'coins' => 'Insufficient coin balance. Please top up your wallet.',
                ]);
            }

            $vendor->update(['coin_balance' => $newBalance]);

            return CoinTransaction::create([
                'vendor_id' => $vendor->id,
                'type' => $type,
                'coins_change' => $coinsChange,
                'balance_after' => $newBalance,
                'reference_type' => null,
                'reference_id' => null,
            ]);
        });
    }
}
