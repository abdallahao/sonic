<?php

namespace App\Http\Requests\Panel;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProductInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateProduct(Request $request, bool $isAdmin, ?Product $product): array
    {
        $rules = [
            'initial_price' => [$product ? 'prohibited' : 'nullable', 'required_with:initial_stock', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'initial_stock' => [$product ? 'prohibited' : 'nullable', 'required_with:initial_price', 'integer', 'min:0', 'max:4294967295'],
            'variants' => [$product ? 'prohibited' : 'nullable', 'array', 'max:30'],
            'variants.*.price' => ['required_with:variants', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'variants.*.quantity' => ['required_with:variants', 'integer', 'min:0', 'max:4294967295'],
            // On create, product_code may be left blank to auto-generate {PREFIX}-0001.
            'product_code' => [
                $product === null ? 'nullable' : 'required',
                'string',
                'max:255',
                Rule::unique('pm_products', 'product_code')->ignore($product?->id),
            ],
            'image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => [
                'required',
                'integer',
                // Only active, non-deleted categories tied to an active vendor type are valid.
                Rule::exists('pm_categories', 'id')->where(fn ($query) => $query
                    ->whereNull('deleted_at')
                    ->whereIn('status_id', fn ($status) => $status
                        ->select('id')
                        ->from('pm_categories_status')
                        ->where('code', 'active'))
                    ->whereIn('vendor_type', fn ($type) => $type
                        ->select('id')
                        ->from('vn_types_of_vendors')
                        ->where('is_active', true))),
            ],
            'currency_id' => [
                'required',
                'integer',
                Rule::exists('core_currencies', 'id')->whereNull('deleted_at'),
            ],
            'status_id' => [
                'nullable',
                'integer',
                Rule::exists('pm_products_status', 'id'),
            ],
        ];

        if ($isAdmin) {
            $rules['vendor_id'] = [
                $product === null ? 'required' : 'nullable',
                'integer',
                // Products may only belong to an active vendor of an active vendor type.
                Rule::exists('vn_vendors', 'id')->where(fn ($query) => $query
                    ->whereNull('deleted_at')
                    ->whereNull('deactivated')
                    ->whereIn('status_id', fn ($status) => $status
                        ->select('id')
                        ->from('vn_vendors_status')
                        ->where('code', 'active'))
                    ->whereIn('type_id', fn ($type) => $type
                        ->select('id')
                        ->from('vn_types_of_vendors')
                        ->where('is_active', true))),
            ];
            $rules['admin_status'] = [
                'nullable',
                'integer',
                Rule::exists('um_admin_status_for_vendor_activities', 'id'),
            ];
        } else {
            $user = $request->user('web');
            abort_unless($user instanceof User && $this->panel->isVendor($user), 403);

            $vendor = $this->panel->ownVendor($user);
            abort_if($vendor === null, 403);

            // Re-validate the vendor's own type/status on vendor writes as a server-side boundary.
            if (! $this->panel->vendorIsActive($vendor)) {
                abort(403);
            }
        }

        $data = $request->validate($rules, $this->validationMessages());

        if (isset($data['category_id'])) {
            $data['category_id'] = (int) $data['category_id'];
            $target = $isAdmin ? ($data['vendor_id'] ?? $product?->vendor_id) : ($product?->vendor_id ?? $vendor->id);
            if (! Category::whereKey($data['category_id'])->where(fn ($q) => $q->whereNull('vendor_id')->orWhere('vendor_id', $target))->exists()) {
                throw ValidationException::withMessages(['category_id' => __('validation.exists', ['attribute' => 'category'])]);
            }
        }

        if (isset($data['currency_id'])) {
            $data['currency_id'] = (int) $data['currency_id'];
        }

        return $data;
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'product_code.required' => 'رمز المنتج مطلوب.',
                'product_code.unique' => 'رمز المنتج مستخدم بالفعل.',
                'image.mimes' => 'صيغة الصورة غير مدعومة. المسموح: PNG أو JPG أو WEBP.',
                'image.max' => 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت.',
                'name.required' => 'اسم المنتج مطلوب.',
                'description.required' => 'وصف المنتج مطلوب.',
                'category_id.required' => 'التصنيف مطلوب.',
                'category_id.exists' => 'التصنيف المحدد غير نشط أو غير موجود.',
                'currency_id.required' => 'العملة مطلوبة.',
                'currency_id.exists' => 'العملة المحددة غير موجودة.',
                'vendor_id.required' => 'المتجر مطلوب.',
                'vendor_id.exists' => 'المتجر المحدد غير نشط أو غير موجود.',
                'status_id.exists' => 'حالة المنتج المحددة غير صالحة.',
                'admin_status.exists' => 'حالة الموافقة المحددة غير صالحة.',
            ];
        }

        return [
            'product_code.required' => 'The product code is required.',
            'product_code.unique' => 'The product code has already been taken.',
            'image.mimes' => 'Unsupported image format. Allowed: PNG, JPG, or WEBP.',
            'image.max' => 'The image size must not exceed 5 MB.',
            'name.required' => 'The product name is required.',
            'description.required' => 'The product description is required.',
            'category_id.required' => 'The category is required.',
            'category_id.exists' => 'The selected category is inactive or does not exist.',
            'currency_id.required' => 'The currency is required.',
            'currency_id.exists' => 'The selected currency does not exist.',
            'vendor_id.required' => 'The vendor is required.',
            'vendor_id.exists' => 'The selected vendor is inactive or does not exist.',
            'status_id.exists' => 'The selected product status is invalid.',
            'admin_status.exists' => 'The selected approval status is invalid.',
        ];
    }
}
