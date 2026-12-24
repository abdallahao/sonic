<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'full_name', 'first_name', 'last_name', 'address', 'mobile_no', 'email', 'email_verified_at']) + ['roles' => $this->resource->getRoleNames()->values(), 'avatar' => $this->resource->imageUrls()[0] ?? null];
    }
}
