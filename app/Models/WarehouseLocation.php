<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseLocation extends Model
{
    protected $table = 'warehouses_locations';
    protected $primaryKey = 'location_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'location_code',
        'name',
        'city',
        'usage',
        'usage_type',
        'sellable',
    ];

    // Dosen's sellable column is varchar "Yes"/"No", not boolean.
    // Accessor converts to proper boolean for app logic.
    public function getSellableAttribute($value): bool
    {
        if (is_bool($value)) return $value;
        return $value === 'Yes' || $value === '1' || (int) $value === 1;
    }

    // Mutator converts boolean back to "Yes"/"No" string for the dosen's schema.
    public function setSellableAttribute($value): void
    {
        $this->attributes['sellable'] = $value ? 'Yes' : 'No';
    }

    public function inventoryStocks()
    {
        return $this->hasMany(InventoryStock::class, 'location_code', 'location_code');
    }
}
