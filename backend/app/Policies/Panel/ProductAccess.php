<?php

namespace App\Policies\Panel;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class ProductAccess
{
    public function authorizeProduct(User $user, string $ability, Product $product): void
    {
        abort_unless(Gate::forUser($user)->allows($ability, $product), 403);
    }
}
