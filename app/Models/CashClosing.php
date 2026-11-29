<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashClosing extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'closing_date',
        'opening_cash',
        'cash_sales',
        'cash_payments',
        'other_cash_in',
        'other_cash_out',
        'expected_cash',
        'actual_cash',
        'variance',
        'variance_explanation',
        'manager_notes',
        'status',
        'created_by',
        'reviewed_by',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'closing_date' => 'date',
        'opening_cash' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'cash_payments' => 'decimal:2',
        'other_cash_in' => 'decimal:2',
        'other_cash_out' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_cash' => 'decimal:2',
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

    // Calculate expected cash balance
    public function calculateExpectedCash(): float
    {
        return (float) $this->opening_cash
            + (float) $this->cash_sales
            + (float) $this->other_cash_in
            - (float) $this->other_cash_out
            - (float) $this->cash_payments;
    }

    // Calculate variance between actual and expected cash
    public function calculateVariance(): ?float
    {
        if ($this->actual_cash === null) {
            return null;
        }

        return (float) $this->actual_cash - $this->calculateExpectedCash();
    }

    // Return a readable variance classification
    public function getVarianceTypeAttribute(): string
    {
        if ($this->variance === null) {
            return 'Not Counted';
        }

        if ((float) $this->variance < 0) {
            return 'Shortage';
        }

        if ((float) $this->variance > 0) {
            return 'Surplus';
        }

        return 'Balanced';
    }
}
