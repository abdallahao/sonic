<?php

namespace App\Policies\Panel;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class VariationAccess
{
    public function authorizeVariation(User $user, string $ability, ProductVariation $variation): void
    {
        $product = Product::withTrashed()->find($variation->product_id);
        abort_if($product === null, 404);
        abort_unless(Gate::forUser($user)->allows($ability, $product), 403);
    }

    public function authorizeProduct(User $user, Product $product): void
    {
        abort_unless(Gate::forUser($user)->allows('update', $product), 403);
    }
}
