<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $p = $this->resource;
        $variations = $p->variations;

        return $p->only(['id', 'product_code', 'name', 'description', 'category_id', 'vendor_id', 'percentage_of_rating', 'number_of_raters']) + [
            'currency' => $p->currency_code, 'vendor_name' => $p->vendor?->company_name, 'category_name' => $p->category?->name,
            'min_price' => $variations->min('price'), 'max_price' => $variations->max('price'), 'in_stock' => $variations->contains(fn ($v) => $v->quantity > 0),
            'is_favorited' => (bool) $p->favorited, 'images' => $p->imageUrls(), 'blurhash' => $p->coverBlurhash(), 'variations' => VariationResource::collection($variations)->resolve($request)];

    }
}
