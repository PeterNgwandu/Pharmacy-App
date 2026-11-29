<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReconciliation extends Model
{
    public const METHODS = [
        'CASH',
        'BANK',
        'LIPA_HAPA',
    ];

    public const STATUSES = [
        'draft',
        'submitted',
        'approved',
        'rejected',
    ];

    public const TRANSACTION_TYPES = [
        'SALES',
        'SUPPLIER_PAYMENTS',
    ];

    protected $fillable = [
        'pharmacy_id',
        'reconciliation_date',
        'payment_method',
        'transaction_type',
        'system_amount',
        'verified_amount',
        'variance',
        'external_reference',
        'notes',
        'manager_notes',
        'status',
        'created_by',
        'reviewed_by',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'reconciliation_date' => 'date',
        'system_amount' => 'decimal:2',
        'verified_amount' => 'decimal:2',
        'variance' => 'decimal:2',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Calculate verified amount minus system amount
    public function calculateVariance(): ?float
    {
        if ($this->verified_amount === null) {
            return null;
        }

        return (float) $this->verified_amount
            - (float) $this->system_amount;
    }

    // Classify reconciliation results
    public function getVarianceTypeAttribute(): string
    {
        if ($this->variance === null) {
            return 'Pending Verification';
        }

        if ((float) $this->variance < 0) {
            return 'Shortfall';
        }

        if ((float) $this->variance > 0) {
            return 'Excess';
        }

        return 'Matched';
    }
}
