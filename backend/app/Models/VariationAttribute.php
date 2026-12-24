<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariationAttribute extends Model
{
    protected $table = 'pm_product_variation_attributes';

    protected $fillable = ['variation_id', 'type_id', 'value_id'];
}
