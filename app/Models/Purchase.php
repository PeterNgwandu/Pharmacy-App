<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'supplier_id',
        'purchase_number',
        'purchase_date',
        'total_amount',
        'status',
        'created_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    // Purchase belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Purchase belongs to one supplier
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // Purchase has many items
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    // User who created the purchase
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Purchase has many supplier payments
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
