<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'sale_id',
        'medicine_id',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    // Sale item belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Sale item belongs to one sale
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    // Sale item belongs to one medicine
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    // Sale item has many batch allocations
    public function batches(): HasMany
    {
        return $this->hasMany(SaleItemBatch::class, 'sale_item_id');
    }
}
