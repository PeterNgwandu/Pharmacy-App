<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pharmacy_id',
        'name',
        'generic_name',
        'brand_name',
        'category_id',
        'dosage_form_id',
        'strength',
        'barcode',
        'base_unit',
        'pack_unit',
        'units_per_pack',
        'reorder_level',
        'status',
        'created_by',
    ];

    // Medicine belongs to one pharmacy
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Medicine belongs to one category
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Medicine belongs to one dosage form
    public function dosageForm(): BelongsTo
    {
        return $this->belongsTo(DosageForm::class);
    }

    // User who created the medicine
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Medicine has many batches
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    // Medicine has many stock movements
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
