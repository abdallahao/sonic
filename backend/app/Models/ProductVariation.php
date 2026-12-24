<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariation extends Model
{
    use HasImages;
    use SoftDeletes;

    /** @var string */
    protected $table = 'pm_product_variations';

    /** @var array<int, string> */
    protected $fillable = ['product_id', 'quantity', 'price'];

    protected function casts(): array
    {
        return ['product_id' => 'integer', 'quantity' => 'integer', 'price' => 'decimal:2'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(VariationAttribute::class, 'variation_id')
            ->join('pm_product_attribute_types as t', 't.id', '=', 'pm_product_variation_attributes.type_id')
            ->join('pm_product_attribute_type_values as v', 'v.id', '=', 'pm_product_variation_attributes.value_id')
            ->whereColumn('v.attribute_type_id', 't.id')
            ->select('pm_product_variation_attributes.*', 't.name as type_name', 'v.name as value_name');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
