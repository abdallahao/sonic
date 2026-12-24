<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\VariationInput;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\Panel\VariationAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class VariationWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VariationInput $input,
        private readonly VariationAccess $policy,
    ) {}

    public function store(Request $request): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        if (! $isAdmin) {
            abort_if($this->panel->ownVendor($user) === null, 403);
        }

        $data = $this->input->validateVariation($request, $user, null);
        $product = $this->targetProduct($data, null, $user, $isAdmin);
        $attributes = $this->input->validateAttributes($data['attributes'] ?? [], $product);

        DB::transaction(function () use ($data, $product, $attributes): void {
            $variation = new ProductVariation;
            $variation->forceFill([
                'product_id' => (int) $product->id,
                'price' => $data['price'],
                'quantity' => (int) $data['quantity'],
            ])->save();

            $this->syncAttributes((int) $variation->id, $attributes);
        });
    }

    /**
     * Create and/or update multiple variations for a single product in one transaction.
     *
     * @return array{created: int, updated: int}
     */
    public function storeBatch(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        if (! $isAdmin) {
            abort_if($this->panel->ownVendor($user) === null, 403);
        }

        $data = $this->input->validateBatch($request, $user);
        $product = $this->targetProduct($data, null, $user, $isAdmin);

        $prepared = [];
        foreach ($data['rows'] as $row) {
            $prepared[] = [
                'id' => isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null,
                'price' => $row['price'],
                'quantity' => (int) $row['quantity'],
                'attributes' => $this->input->validateAttributes($row['attributes'] ?? [], $product),
            ];
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($prepared, $product, &$created, &$updated): void {
            $existingIds = array_values(array_unique(array_filter(array_column($prepared, 'id'))));
            $existingMap = collect();
            if ($existingIds !== []) {
                sort($existingIds);
                $existingMap = ProductVariation::query()
                    ->where('product_id', (int) $product->id)
                    ->whereIn('id', $existingIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                abort_if($existingMap->count() !== count($existingIds), 403);
            }

            foreach ($prepared as $row) {
                if ($row['id'] !== null) {
                    /** @var ProductVariation $variation */
                    $variation = $existingMap->get($row['id']);
                    $variation->forceFill([
                        'price' => $row['price'],
                        'quantity' => $row['quantity'],
                    ])->save();
                    $this->syncAttributes((int) $variation->id, $row['attributes']);
                    $updated++;
                } else {
                    $variation = new ProductVariation;
                    $variation->forceFill([
                        'product_id' => (int) $product->id,
                        'price' => $row['price'],
                        'quantity' => $row['quantity'],
                    ])->save();
                    $this->syncAttributes((int) $variation->id, $row['attributes']);
                    $created++;
                }
            }
        });

        return ['created' => $created, 'updated' => $updated];
    }

    public function update(Request $request, ProductVariation $variation): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $this->policy->authorizeVariation($user, 'update', $variation);
        $isAdmin = $this->panel->isAdmin($user);

        if (! $isAdmin) {
            abort_if($this->panel->ownVendor($user) === null, 403);
        }

        $data = $this->input->validateVariation($request, $user, $variation);
        $product = $this->targetProduct($data, $variation, $user, $isAdmin);

        // Missing attributes on a price/stock edit keep existing mappings; product moves clear stale ones.
        $hasAttributes = array_key_exists('attributes', $data);
        $attributes = $hasAttributes ? $this->input->validateAttributes($data['attributes'] ?? [], $product) : [];

        DB::transaction(function () use ($variation, $data, $product, $attributes, $hasAttributes): void {
            $productChanged = (int) $variation->product_id !== (int) $product->id;

            $variation->forceFill([
                'product_id' => (int) $product->id,
                'price' => $data['price'],
                'quantity' => (int) $data['quantity'],
            ])->save();

            if ($hasAttributes || $productChanged) {
                $this->syncAttributes((int) $variation->id, $attributes);
            }
        });
    }

    public function destroy(Request $request, ProductVariation $variation): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $this->policy->authorizeVariation($user, 'delete', $variation);

        DB::transaction(function () use ($variation): void {
            DB::table('pm_product_variation_attributes')
                ->where('variation_id', $variation->id)
                ->delete();
            $variation->delete();
        });
    }

    private function targetProduct(array $data, ?ProductVariation $variation, User $user, bool $isAdmin): Product
    {
        $productId = $data['product_id'] ?? $variation?->product_id;
        $product = Product::query()->findOrFail((int) $productId);

        $this->policy->authorizeProduct($user, $product);

        if (! $isAdmin) {
            $vendor = Vendor::query()->find($product->vendor_id);
            abort_if($vendor === null || ! $this->panel->vendorIsActive($vendor), 403);
        }

        return $product;
    }

    private function syncAttributes(int $variationId, array $attributes): void
    {
        DB::table('pm_product_variation_attributes')
            ->where('variation_id', $variationId)
            ->delete();

        if ($attributes === []) {
            return;
        }

        $now = now();
        $rows = [];
        foreach ($attributes as $typeId => $valueId) {
            $rows[] = [
                'variation_id' => $variationId,
                'type_id' => $typeId,
                'value_id' => $valueId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('pm_product_variation_attributes')->insert($rows);
    }
}
