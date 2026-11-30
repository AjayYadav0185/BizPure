<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $value
 * @property string $type
 *
 * Platform-wide settings (not vendor-scoped). Editable by the super admin.
 */
class Setting extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'value' => 'string',
    ];

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, $value, string $type = 'string'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type]
        );
    }

    public static function coinPrice(): float
    {
        return (float) static::get('coin_price', 10);
    }

    public static function minWithdrawal(): float
    {
        return (float) static::get('min_withdrawal', 50);
    }

    public static function jarAgeingDays(): int
    {
        return (int) static::get('jar_ageing_days', 7);
    }

    public static function depositPerJar(): float
    {
        return (float) static::get('deposit_per_jar', 20);
    }

    public static function maxJarsAllowed(): int
    {
        return (int) static::get('max_jars_allowed', 10);
    }

    public static function cutoffTime(): string
    {
        return static::get('cutoff_time', '21:00');
    }

    public static function holidayCutoff(): int
    {
        return (int) static::get('holiday_cutoff', 3);
    }

    public static function coinsPerOrder(): int
    {
        return (int) static::get('coins_per_order', 2);
    }

    public static function coinsPerPaymentApproval(): int
    {
        return (int) static::get('coins_per_payment_approval', 2);
    }
}