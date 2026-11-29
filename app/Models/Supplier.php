<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Supplier extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'name',
        'phone',
        'email',
        'address',
        'status',
        'created_by',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    // Supplier belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // User who created the supplier
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Supplier has many purchases
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    // Supplier has many payments through purchases
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(
            SupplierPayment::class,
            Purchase::class,
            'supplier_id',
            'purchase_id',
            'id',
            'id'
        );
    }
}
