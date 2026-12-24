<?php

namespace App\Services\Panel;

use App\Contracts\ImageStorage;
use App\Http\Requests\Panel\ProductInput;
use App\Models\Product;
use App\Models\User;
use App\Models\VariationAttribute;
use App\Models\Vendor;
use App\Policies\Panel\ProductAccess;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProductWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly ProductInput $input,
        private readonly ProductAccess $policy,
    ) {}

    public function store(Request $request): Product
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateProduct($request, $isAdmin, null);

        $vendorId = $isAdmin ? (int) $data['vendor_id'] : (int) $ownVendor->id;
        $statusId = (int) ($data['status_id'] ?? $this->panel->lookupId('pm_products_status', 'active'));
        // Vendor writes always require fresh admin approval; never trust posted approval fields.
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'))
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        return DB::transaction(function () use ($request, $user, $data, $vendorId, $statusId, $adminStatusId): Product {
            $code = trim((string) ($data['product_code'] ?? ''));
            if ($code === '') {
                $code = $this->generateProductCode($vendorId);
            }

            $product = new Product;
            $product->forceFill([
                'product_code' => $code,
                'name' => $data['name'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'vendor_id' => $vendorId,
                'currency_id' => $data['currency_id'],
                'status_id' => $statusId,
                'admin_status' => $adminStatusId,
                'deactivated' => $this->statusCode($statusId) === 'active' ? null : now(),
            ])->save();

            if (! empty($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    $product->variations()->create([
                        'price' => $variant['price'],
                        'quantity' => (int) $variant['quantity'],
                    ]);
                }
            } elseif (isset($data['initial_price'], $data['initial_stock'])) {
                $product->variations()->create(['price' => $data['initial_price'], 'quantity' => $data['initial_stock']]);
            }

            $this->attachOptionalImage($request, $user, $product);

            return $product;
        });
    }

    public function update(Request $request, Product $product): void
    {
        $user = $this->panel->panelUser($request);
        $this->policy->authorizeProduct($user, 'update', $product);

        $isAdmin = $this->panel->isAdmin($user);
        $data = $this->input->validateProduct($request, $isAdmin, $product);

        // Vendors can never reassign ownership; Admin may move a product to another active vendor.
        $vendorId = $isAdmin
            ? (int) ($data['vendor_id'] ?? $product->vendor_id)
            : (int) $product->vendor_id;
        $statusId = (int) ($data['status_id'] ?? $product->status_id);
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $product->admin_status)
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::transaction(function () use ($request, $user, $product, $data, $vendorId, $statusId, $adminStatusId): void {
            $product->forceFill([
                'product_code' => $data['product_code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'vendor_id' => $vendorId,
                'currency_id' => $data['currency_id'],
                'status_id' => $statusId,
                'admin_status' => $adminStatusId,
                'deactivated' => $this->statusCode($statusId) === 'active'
                    ? null
                    : ($product->deactivated ?? now()),
            ])->save();
            $this->attachOptionalImage($request, $user, $product);
        });
    }

    public function destroy(Request $request, Product $product): void
    {
        $user = $this->panel->panelUser($request);
        $this->policy->authorizeProduct($user, 'delete', $product);

        DB::transaction(function () use ($product): void {
            $product->delete();
        });
    }

    public function duplicate(Request $request, Product $product): Product
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);

        $pendingId = (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');
        $suffix = $this->panel->isArabic() ? ' (نسخة)' : ' (Copy)';

        return DB::transaction(function () use ($user, $product, $pendingId, $suffix): Product {
            $product = $this->lockOwnedProduct($user, $product->id, false);
            $clone = new Product;
            $clone->forceFill([
                'product_code' => $this->generateProductCode((int) $product->vendor_id),
                'name' => Str::substr($product->name, 0, 255 - Str::length($suffix)).$suffix,
                'description' => $product->description,
                'category_id' => $product->category_id,
                'vendor_id' => $product->vendor_id,
                'currency_id' => $product->currency_id,
                'status_id' => $product->status_id,
                'admin_status' => $pendingId,
                'deactivated' => $product->deactivated,
            ])->save();

            $variations = $product->variations()->lockForUpdate()->get();
            $attrsByVariation = VariationAttribute::whereIn('variation_id', $variations->pluck('id'))
                ->get()
                ->groupBy('variation_id');

            foreach ($variations as $variation) {
                $copy = $clone->variations()->create([
                    'price' => $variation->price,
                    'quantity' => 0,
                ]);
                foreach ($attrsByVariation->get($variation->id, collect()) as $option) {
                    $option->replicate()->forceFill(['variation_id' => $copy->id])->save();
                }
            }

            return $clone;
        });
    }

    public function restore(Request $request, string $productId): Product
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);

        abort_unless(ctype_digit($productId), 404);

        return DB::transaction(function () use ($user, $productId): Product {
            $product = $this->lockOwnedProduct($user, (int) $productId, true);
            $product->restore();

            return $product;
        });
    }

    private function lockOwnedProduct(User $user, int $id, bool $trashed): Product
    {
        $query = $trashed ? Product::onlyTrashed() : Product::query();

        return $query->join('vn_vendors as v', 'v.id', '=', 'pm_products.vendor_id')
            ->whereNull('v.deleted_at')
            ->when(! $this->panel->isAdmin($user), fn ($q) => $q->where('v.user_id', $user->getAuthIdentifier()))
            ->whereKey($id)->select('pm_products.*')->lockForUpdate()->firstOrFail();
    }

    private function generateProductCode(int $vendorId): string
    {
        $vendor = Vendor::query()->whereKey($vendorId)->lockForUpdate()->firstOrFail();
        $prefix = strtoupper($vendor->product_code_prefix ?: 'PRD');

        // The fallback namespace is shared by all vendors without a prefix.
        if ($prefix === 'PRD') {
            DB::table('pm_products_status')->where('code', 'active')->lockForUpdate()->firstOrFail();
        }

        $codes = Product::withTrashed()->where('product_code', 'like', $prefix.'-%')
            ->lockForUpdate()->pluck('product_code');
        $max = 0;
        foreach ($codes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d{1,18})$/iD', $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return sprintf('%s-%04d', $prefix, $max + 1);
    }

    private function attachOptionalImage(Request $request, User $user, Product $product): void
    {
        if (! $request->hasFile('image')) {
            return;
        }

        if (! app()->bound(ImageStorage::class) || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages(['image' => $this->panel->isArabic()
                ? 'رفع الصور غير متاح حالياً.' : 'Image uploads are currently unavailable.']);
        }

        app(MediaService::class)->attachProduct($user, $product, $request->file('image'));
    }

    private function statusCode(int $statusId): ?string
    {
        $code = DB::table('pm_products_status')->where('id', $statusId)->value('code');

        return is_string($code) ? $code : null;
    }
}
