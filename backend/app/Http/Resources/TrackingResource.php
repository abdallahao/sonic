<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class TrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource, ['order_id', 'order_status', 'driver_id', 'driver_location']);
    }
}
