<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $v = $this->resource;

        return ['id' => $v->id, 'price' => (float) $v->price, 'price_decimal' => $v->price, 'quantity' => $v->quantity, 'images' => $v->imageUrls(), 'attributes' => $v->options->map(fn ($item) => ['type_id' => $item->type_id, 'type' => $item->type_name, 'value_id' => $item->value_id, 'value' => $item->value_name])->values()->all()];
    }
}
