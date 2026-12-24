<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasImages;
    use SoftDeletes;

    /** @var string */
    protected $table = 'pm_categories';

    /** @var array<int, string> */
    protected $fillable = ['name', 'description', 'parent_id', 'vendor_type', 'status_id'];

    protected function casts(): array
    {
        return ['parent_id' => 'integer', 'vendor_type' => 'integer', 'status_id' => 'integer'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
