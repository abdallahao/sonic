<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    /** @var string */
    protected $table = 'pm_orders';

    /** @var array<int, string> */
    protected $fillable = ['buyer_id', 'seller_id', 'driver_id', 'address_book_id', 'location', 'total', 'delivery_fee', 'after_discount', 'last_status', 'checkout_status', 'idempotency_key', 'order_driver_reach_time', 'expires_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => 'array',
            'expires_at' => 'datetime', 'cancelled_at' => 'datetime',
            'total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'after_discount' => 'decimal:2',
            'order_driver_reach_time' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'seller_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class, 'last_status');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_book_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('Admin', 'web')) {
            return $query;
        }

        // Combine role scopes so an account with multiple roles sees the union, never more.
        return $query->where(function (Builder $scoped) use ($user): void {
            $matched = false;

            if ($user->hasRole('User', 'web')) {
                $scoped->orWhere('buyer_id', $user->id);
                $matched = true;
            }

            if ($user->hasRole('Vendor', 'web')) {
                $scoped->orWhereIn(
                    'seller_id',
                    DB::table('vn_vendors')->select('id')->where('user_id', $user->id),
                );
                $matched = true;
            }

            if ($user->hasRole('Driver', 'web')) {
                $scoped->orWhereIn(
                    'driver_id',
                    DB::table('dr_drivers')->select('id')->where('user_id', $user->id),
                );
                $matched = true;
            }

            if (! $matched) {
                $scoped->whereRaw('1 = 0');
            }
        });
    }
}
