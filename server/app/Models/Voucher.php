<?php

// File: app/Models/Voucher.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'banner_path',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_purchase_amount',
        'points_cost',
        'quota',
        'used_count',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'min_purchase_amount' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function userVouchers(): HasMany
    {
        return $this->hasMany(UserVoucher::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasReferences(): bool
    {
        return $this->userVouchers()->exists() || $this->orders()->exists();
    }

    public function deleteIfUnreferenced(): bool
    {
        return DB::transaction(function (): bool {
            $voucher = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($voucher->hasReferences()) {
                return false;
            }

            return (bool) $voucher->delete();
        });
    }
}
