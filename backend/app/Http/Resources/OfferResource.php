<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource, ['id', 'vendor_id', 'code', 'name', 'description', 'type', 'value', 'minimum_total', 'starting_date', 'ended_date', 'product_ids']);
    }
}
