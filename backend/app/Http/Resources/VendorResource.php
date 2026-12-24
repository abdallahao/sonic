<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'company_name', 'description', 'location', 'maximum_distance', 'starting_time', 'closing_time']) + ['logo' => $this->resource->imageUrls()[0] ?? null];
    }
}
