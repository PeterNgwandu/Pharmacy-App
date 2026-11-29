<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',
    ];

    public function createdCashClosings(): HasMany
    {
        return $this->hasMany(CashClosing::class, 'created_by');
    }

    public function reviewedCashClosing(): HasMany
    {
        return $this->hasMany(CashClosing::class, 'reviewed_by');
    }

    public function createdPaymentReconciliations(): HasMany
    {
        return $this->hasMany(PaymentReconciliation::class, 'created_by');
    }

    public function reviewedPaymentReconciliations(): HasMany
    {
        return $this->hasMany(PaymentReconciliation::class, 'reviewed_by');
    }

    public function pharmacies(): BelongsToMany
    {
        return $this->belongsToMany(Pharmacy::class)
            ->withPivot('is_active')
            ->withTimestamps();
    }
}
