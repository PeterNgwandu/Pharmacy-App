<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DosageForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'pharmacy_id',
        'name',
        'description',
    ];

    // A dosage form belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // A dosage form has many medicines
    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class);
    }
}
