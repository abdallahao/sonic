<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasImages;
    use SoftDeletes;

    /** @var string */
    protected $table = 'vn_vendors';

    /** @var array<int, string> */
    protected $fillable = ['company_name', 'description', 'location', 'maximum_distance', 'starting_time', 'closing_time', 'parent_id', 'user_id', 'type_id', 'status_id', 'deactivated'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => 'array', 'is_primary' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('deactivated')
            ->whereIn('status_id', fn ($status) => $status
                ->select('id')
                ->from('vn_vendors_status')
                ->where('code', 'active'))
            ->whereIn('type_id', fn ($type) => $type
                ->select('id')
                ->from('vn_types_of_vendors')
                ->where('is_active', true));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }
}
