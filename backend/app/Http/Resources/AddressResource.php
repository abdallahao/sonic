<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'user_id', 'name', 'details', 'mobile_no', 'location', 'created_at', 'updated_at']);
    }
}
