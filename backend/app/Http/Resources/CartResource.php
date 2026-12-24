<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource, ['id', 'vendor_id', 'items', 'total']) + ['currency' => config('sonic.local.currency'), 'total_decimal' => Money::format(Money::cents($this->resource['total']))];
    }
}
