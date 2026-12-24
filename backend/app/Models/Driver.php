<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use SoftDeletes;

    /** @var string */
    protected $table = 'dr_drivers';

    /** @var array<int, string> */
    protected $fillable = ['location', 'driving_license_no', 'driving_license_ended', 'user_id', 'type_id', 'status_id', 'deactivated', 'is_online', 'last_seen_at', 'location_updated_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => 'array', 'is_online' => 'boolean', 'last_seen_at' => 'datetime', 'location_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'driver_id');
    }

    public function bufferedOrders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'dr_driver_orders_buffering', 'driver_id', 'order_id')
            ->withPivot('status')
            ->withTimestamps();
    }
}
