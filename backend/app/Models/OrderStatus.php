<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    /** @var string */
    protected $table = 'pm_order_status';

    /** @var array<int, string> */
    protected $fillable = ['code', 'name'];
}
