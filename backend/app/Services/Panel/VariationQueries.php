<?php

namespace App\Services\Panel;

use App\Models\ProductVariation;
use App\Models\User;
use App\Policies\Panel\VariationAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class VariationQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VariationAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        $query = ProductVariation::query()
            ->with(['product.vendor', 'product.category'])
            ->whereHas('product');

        // Admins see every variation; vendors only see variations of their own products.
        if (! $isAdmin) {
            $query->whereHas('product.vendor', fn ($vendor) => $vendor
                ->where('user_id', $user->getAuthIdentifier()));
        }

        $variations = $query->orderBy('id')->get();

        $attributes = DB::table('pm_product_variation_attributes as assignment')
            ->join('pm_product_attribute_types as type', 'type.id', '=', 'assignment.type_id')
            ->join('pm_product_attribute_type_values as value', 'value.id', '=', 'assignment.value_id')
            ->whereIn('assignment.variation_id', $variations->pluck('id'))
            ->orderBy('type.name')
            ->orderBy('value.name')
            ->get([
                'assignment.variation_id',
                'type.name as type_name',
                'value.name as value_name',
            ])
            ->groupBy('variation_id');

        return [
            'variations' => $variations,
            'attributes' => $attributes,
            'isAdmin' => $isAdmin,
        ];
    }

    public function create(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        if (! $isAdmin) {
            abort_if($this->panel->ownVendor($user) === null, 403);
        }

        $products = $this->availableProducts($user, $isAdmin);
        $selectedProductId = $this->selectedProductId($request, $products, null);

        $existingVariations = $this->existingVariationsForProduct($selectedProductId);

        return array_merge([
            'variation' => new ProductVariation,
            'products' => $products,
            'selectedProductId' => $selectedProductId,
            'currentAttributes' => [],
            'existingVariations' => $existingVariations,
            'isAdmin' => $isAdmin,
        ], $this->attributeFormData($products, $selectedProductId));
    }

    public function edit(Request $request, ProductVariation $variation): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $this->policy->authorizeVariation($user, 'update', $variation);
        $isAdmin = $this->panel->isAdmin($user);

        $products = $this->availableProducts($user, $isAdmin);
        $selectedProductId = $this->selectedProductId($request, $products, (int) $variation->product_id);
        $selectedProductId ??= (int) $variation->product_id;

        $currentAttributes = DB::table('pm_product_variation_attributes')
            ->where('variation_id', $variation->id)
            ->pluck('value_id', 'type_id')
            ->map(fn ($value): int => (int) $value)
            ->all();

        return array_merge([
            'variation' => $variation,
            'products' => $products,
            'selectedProductId' => $selectedProductId,
            'currentAttributes' => $currentAttributes,
            'isAdmin' => $isAdmin,
        ], $this->attributeFormData($products, $selectedProductId));
    }

    private function availableProducts(User $user, bool $isAdmin): Collection
    {
        $query = DB::table('pm_products as product')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'product.vendor_id')
            ->whereNull('product.deleted_at')
            ->whereNull('vendor.deleted_at');

        if (! $isAdmin) {
            $query->where('vendor.user_id', $user->getAuthIdentifier());
        }

        return $query
            ->orderBy('product.name')
            ->orderBy('product.id')
            ->get(['product.id', 'product.product_code', 'product.name', 'product.category_id']);
    }

    private function selectedProductId(Request $request, Collection $products, ?int $fallback): ?int
    {
        $candidate = $request->old('product_id', $request->query('product_id', $fallback ?? $products->first()?->id));
        if (! is_numeric($candidate)) {
            return null;
        }

        $id = (int) $candidate;

        return $products->contains(fn (object $product): bool => (int) $product->id === $id) ? $id : null;
    }

    private function existingVariationsForProduct(?int $productId): array
    {
        if ($productId === null) {
            return [];
        }

        $rows = DB::table('pm_product_variations')
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'price', 'quantity']);

        if ($rows->isEmpty()) {
            return [];
        }

        $attrRows = DB::table('pm_product_variation_attributes')
            ->whereIn('variation_id', $rows->pluck('id'))
            ->get(['variation_id', 'type_id', 'value_id'])
            ->groupBy('variation_id');

        return $rows->map(function (object $row) use ($attrRows): array {
            $attrs = [];
            foreach ($attrRows->get($row->id, collect()) as $a) {
                $attrs[(int) $a->type_id] = (int) $a->value_id;
            }

            return [
                'id' => (int) $row->id,
                'price' => number_format((float) $row->price, 2, '.', ''),
                'quantity' => (int) $row->quantity,
                'attributes' => $attrs,
            ];
        })->values()->all();
    }

    private function attributeFormData(Collection $products, ?int $selectedProductId): array
    {
        $selectedProduct = $selectedProductId === null
            ? null
            : $products->first(fn (object $product): bool => (int) $product->id === $selectedProductId);

        if ($selectedProduct === null) {
            return [
                'attributeTypes' => collect(),
                'valuesByType' => collect(),
            ];
        }

        $attributeTypes = DB::table('pm_product_category_attribute_types as assignment')
            ->join('pm_product_attribute_types as type', 'type.id', '=', 'assignment.attribute_type_id')
            ->where('assignment.category_id', $selectedProduct->category_id)
            ->orderBy('type.name')
            ->orderBy('type.id')
            ->get(['type.id', 'type.name']);

        $valuesByType = $attributeTypes->isEmpty()
            ? collect()
            : DB::table('pm_product_attribute_type_values')
                ->whereIn('attribute_type_id', $attributeTypes->pluck('id'))
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->groupBy('attribute_type_id');

        return [
            'attributeTypes' => $attributeTypes,
            'valuesByType' => $valuesByType,
        ];
    }
}
