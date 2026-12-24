<?php

namespace App\Http\Requests\Panel;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\Panel\VariationAccess;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class VariationInput
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VariationAccess $policy,
    ) {}

    public function validateVariation(Request $request, User $user, ?ProductVariation $variation): array
    {
        // Reject cross-vendor product targets before validation so ownership is never bypassed.
        $submittedProductId = $request->input('product_id');
        if ($submittedProductId !== null && $submittedProductId !== '' && is_numeric($submittedProductId)) {
            $candidate = Product::query()->find((int) $submittedProductId);
            if ($candidate !== null) {
                $this->policy->authorizeProduct($user, $candidate);
            }
        }

        $data = $request->validate([
            'product_id' => [
                $variation === null ? 'required' : 'nullable',
                'integer',
                Rule::exists('pm_products', 'id')->whereNull('deleted_at'),
            ],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'attributes' => ['nullable', 'array'],
        ], $this->validationMessages());

        return $data;
    }

    public function validateBatch(Request $request, User $user): array
    {
        $submittedProductId = $request->input('product_id');
        if ($submittedProductId !== null && $submittedProductId !== '' && is_numeric($submittedProductId)) {
            $candidate = Product::query()->find((int) $submittedProductId);
            if ($candidate !== null) {
                $this->policy->authorizeProduct($user, $candidate);
            }
        }

        return $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('pm_products', 'id')->whereNull('deleted_at'),
            ],
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.id' => ['nullable', 'integer'],
            'rows.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'rows.*.quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'rows.*.attributes' => ['nullable', 'array'],
        ], $this->batchValidationMessages());
    }

    private function batchValidationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'product_id.required' => 'المنتج مطلوب.',
                'product_id.integer' => 'المنتج المحدد غير صالح.',
                'product_id.exists' => 'المنتج المحدد غير موجود.',
                'rows.required' => 'أضف صف خيار واحد على الأقل.',
                'rows.array' => 'بيانات الخيارات غير صالحة.',
                'rows.min' => 'أضف صف خيار واحد على الأقل.',
                'rows.max' => 'الحد الأقصى 100 خيار في المرة الواحدة.',
                'rows.*.price.required' => 'السعر مطلوب في كل صف.',
                'rows.*.price.numeric' => 'السعر يجب أن يكون رقماً.',
                'rows.*.price.decimal' => 'السعر يجب ألا يتجاوز منزلتين عشريتين.',
                'rows.*.price.min' => 'السعر لا يمكن أن يكون صفراً أو سالباً.',
                'rows.*.price.max' => 'السعر أكبر من الحد المسموح.',
                'rows.*.quantity.required' => 'الكمية مطلوبة في كل صف.',
                'rows.*.quantity.integer' => 'الكمية يجب أن تكون عدداً صحيحاً.',
                'rows.*.quantity.min' => 'الكمية لا يمكن أن تكون سالبة.',
                'rows.*.quantity.max' => 'الكمية أكبر من الحد المسموح.',
                'rows.*.attributes.array' => 'الخصائص المحددة غير صالحة.',
            ];
        }

        return [
            'product_id.required' => 'The product is required.',
            'product_id.integer' => 'The selected product is invalid.',
            'product_id.exists' => 'The selected product does not exist.',
            'rows.required' => 'Add at least one variation row.',
            'rows.array' => 'Variation rows are invalid.',
            'rows.min' => 'Add at least one variation row.',
            'rows.max' => 'Maximum 100 variations per batch.',
            'rows.*.price.required' => 'Price is required on every row.',
            'rows.*.price.numeric' => 'Price must be a number.',
            'rows.*.price.decimal' => 'Price may have at most two decimal places.',
            'rows.*.price.min' => 'Price must be greater than zero.',
            'rows.*.price.max' => 'Price exceeds the maximum allowed value.',
            'rows.*.quantity.required' => 'Quantity is required on every row.',
            'rows.*.quantity.integer' => 'Quantity must be a whole number.',
            'rows.*.quantity.min' => 'Quantity cannot be negative.',
            'rows.*.quantity.max' => 'Quantity exceeds the maximum allowed value.',
            'rows.*.attributes.array' => 'The selected attributes are invalid.',
        ];
    }

    public function validateAttributes(mixed $input, Product $product): array
    {
        if ($input === null || $input === '') {
            return [];
        }

        if (! is_array($input)) {
            $this->failAttributes();
        }

        $valid = [];
        foreach ($input as $typeId => $valueId) {
            if ($valueId === null || $valueId === '') {
                continue;
            }

            if (! is_numeric($typeId) || (int) $typeId <= 0 || ! is_numeric($valueId) || (int) $valueId <= 0) {
                $this->failAttributes();
            }

            $typeId = (int) $typeId;
            $valueId = (int) $valueId;

            // Attribute type must be mapped to the product category and the value must belong to that type.
            $mapped = DB::table('pm_product_category_attribute_types')
                ->where('category_id', $product->category_id)
                ->where('attribute_type_id', $typeId)
                ->exists();
            if (! $mapped) {
                $this->failAttributes();
            }

            $valueBelongs = DB::table('pm_product_attribute_type_values')
                ->where('id', $valueId)
                ->where('attribute_type_id', $typeId)
                ->exists();
            if (! $valueBelongs) {
                $this->failAttributes();
            }

            $valid[$typeId] = $valueId;
        }

        return $valid;
    }

    private function failAttributes(): never
    {
        throw ValidationException::withMessages([
            'attributes' => $this->panel->isArabic()
                ? 'قيم الخصائص المحددة غير صالحة لتصنيف المنتج.'
                : 'The selected attribute values are invalid for the product category.',
        ]);
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'product_id.required' => 'المنتج مطلوب.',
                'product_id.integer' => 'المنتج المحدد غير صالح.',
                'product_id.exists' => 'المنتج المحدد غير موجود.',
                'price.required' => 'السعر مطلوب.',
                'price.numeric' => 'السعر يجب أن يكون رقماً.',
                'price.decimal' => 'السعر يجب ألا يتجاوز منزلتين عشريتين.',
                'price.min' => 'السعر لا يمكن أن يكون سالباً.',
                'price.max' => 'السعر أكبر من الحد المسموح.',
                'quantity.required' => 'الكمية مطلوبة.',
                'quantity.integer' => 'الكمية يجب أن تكون عدداً صحيحاً.',
                'quantity.min' => 'الكمية لا يمكن أن تكون سالبة.',
                'quantity.max' => 'الكمية أكبر من الحد المسموح.',
                'attributes.array' => 'الخصائص المحددة غير صالحة.',
            ];
        }

        return [
            'product_id.required' => 'The product is required.',
            'product_id.integer' => 'The selected product is invalid.',
            'product_id.exists' => 'The selected product does not exist.',
            'price.required' => 'The price is required.',
            'price.numeric' => 'The price must be a number.',
            'price.decimal' => 'The price may have at most two decimal places.',
            'price.min' => 'The price cannot be negative.',
            'price.max' => 'The price exceeds the maximum allowed value.',
            'quantity.required' => 'The quantity is required.',
            'quantity.integer' => 'The quantity must be a whole number.',
            'quantity.min' => 'The quantity cannot be negative.',
            'quantity.max' => 'The quantity exceeds the maximum allowed value.',
            'attributes.array' => 'The selected attributes are invalid.',
        ];
    }
}
