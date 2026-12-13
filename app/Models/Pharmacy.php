<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pharmacy extends Model
{
    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'is_active',
        'is_vat_registered',
        'vat_number',
        'vat_rate',
        'vat_effective_from',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_vat_registered' => 'boolean',
            'vat_rate' => 'decimal:2',
            'vat_effective_from' => 'date',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'pharmacy_user',
            'pharmacy_id',
            'user_id'
        )
            ->withPivot('is_active')
            ->withTimestamps();
    }
}
