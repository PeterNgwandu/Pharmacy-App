<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'purchase_id',
        'medicine_id',
        'batch_number',
        'manufactured_at',
        'expires_at',
        'quantity',
        'purchase_price',
        'selling_price',
        'subtotal',
    ];

    protected $casts = [
        'manufactured_at' => 'date',
        'expires_at' => 'date',
        'quantity' => 'integer',
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    // Purchase item belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Purchase item belongs to one purchase
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    // Purchase item belongs to one medicine
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
