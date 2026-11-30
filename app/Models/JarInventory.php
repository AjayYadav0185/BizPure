<?php

namespace App\Models;

use App\Scopes\ScopesByVendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $vendor_id
 * @property string $location
 * @property int $quantity
 */
class JarInventory extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new ScopesByVendor());
    }

    protected $casts = [
        'quantity' => 'integer',
    ];

    public const LOCATION_GODOWN = 'godown';
    public const LOCATION_WITH_CUSTOMERS = 'with_customers';
    public const LOCATION_ON_VEHICLES = 'on_vehicles';
    public const LOCATION_DAMAGED = 'damaged';
    public const LOCATION_LOST_WRITTEN_OFF = 'lost_written_off';

    public static function allLocations(): array
    {
        return [
            self::LOCATION_GODOWN,
            self::LOCATION_WITH_CUSTOMERS,
            self::LOCATION_ON_VEHICLES,
            self::LOCATION_DAMAGED,
            self::LOCATION_LOST_WRITTEN_OFF,
        ];
    }
}