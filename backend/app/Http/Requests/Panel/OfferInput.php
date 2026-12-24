<?php

namespace App\Http\Requests\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class OfferInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateOffer(Request $request, bool $isAdmin, ?object $offer): array
    {
        $rules = [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vn_offers', 'code')->ignore($offer?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type_id' => [
                'required',
                'integer',
                Rule::exists('vn_coupons_types', 'id')->whereIn('code', ['percentage', 'free_shipping']),
            ],
            'amount' => ['required', 'integer', 'min:0'],
            'value' => ['required', 'numeric', 'min:0'],
            'minimum_total' => ['required', 'numeric', 'min:0'],
            'starting_date' => ['required', 'date'],
            'ended_date' => ['required', 'date', 'after_or_equal:starting_date'],
            'status' => ['nullable', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'distinct'],
        ];

        if ($isAdmin) {
            $rules['vendor_id'] = [
                $offer === null ? 'required' : 'nullable',
                'integer',
                // Offers may only belong to an active vendor of an active vendor type.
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

        $typeCode = DB::table('vn_coupons_types')->where('id', $data['type_id'])->value('code');
        if ($typeCode === 'percentage' && (float) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => [$this->panel->isArabic()
                    ? 'قيمة النسبة المئوية يجب ألا تتجاوز 100.'
                    : 'The percentage value must not exceed 100.'],
            ]);
        }

        return $data;
    }

    public function validateProducts(array $productIds, int $vendorId): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if ($ids === []) {
            return [];
        }

        $owned = DB::table('pm_products')
            ->whereIn('id', $ids)
            ->where('vendor_id', $vendorId)
            ->whereNull('deleted_at')
            ->count();

        // Every selected product must exist, be live, and belong to the offer's vendor.
        if ($owned !== count($ids)) {
            throw ValidationException::withMessages([
                'product_ids' => [$this->panel->isArabic()
                    ? 'المنتجات المحددة يجب أن تكون تابعة لمتجر العرض.'
                    : 'Selected products must belong to the offer vendor.'],
            ]);
        }

        return $ids;
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'code.required' => 'رمز العرض مطلوب.',
                'code.unique' => 'رمز العرض مستخدم بالفعل.',
                'name.required' => 'اسم العرض مطلوب.',
                'type_id.required' => 'نوع العرض مطلوب.',
                'type_id.exists' => 'نوع العرض المحدد غير صالح.',
                'amount.required' => 'عدد مرات الاستخدام مطلوب.',
                'amount.integer' => 'عدد مرات الاستخدام يجب أن يكون رقماً صحيحاً.',
                'amount.min' => 'عدد مرات الاستخدام لا يمكن أن يكون سالباً.',
                'value.required' => 'قيمة العرض مطلوبة.',
                'value.numeric' => 'قيمة العرض يجب أن تكون رقماً.',
                'value.min' => 'قيمة العرض لا يمكن أن تكون سالبة.',
                'minimum_total.required' => 'الحد الأدنى للطلب مطلوب.',
                'minimum_total.numeric' => 'الحد الأدنى للطلب يجب أن يكون رقماً.',
                'minimum_total.min' => 'الحد الأدنى للطلب لا يمكن أن يكون سالباً.',
                'starting_date.required' => 'تاريخ البداية مطلوب.',
                'starting_date.date' => 'تاريخ البداية غير صالح.',
                'ended_date.required' => 'تاريخ الانتهاء مطلوب.',
                'ended_date.date' => 'تاريخ الانتهاء غير صالح.',
                'ended_date.after_or_equal' => 'تاريخ الانتهاء يجب ألا يسبق تاريخ البداية.',
                'vendor_id.required' => 'المتجر مطلوب.',
                'vendor_id.exists' => 'المتجر المحدد غير نشط أو غير موجود.',
                'status.boolean' => 'حالة العرض غير صالحة.',
                'admin_status.exists' => 'حالة الموافقة المحددة غير صالحة.',
                'product_ids.array' => 'المنتجات المحددة غير صالحة.',
                'product_ids.*.integer' => 'المنتج المحدد غير صالح.',
                'product_ids.*.distinct' => 'المنتج المحدد مكرر.',
            ];
        }

        return [
            'code.required' => 'The offer code is required.',
            'code.unique' => 'The offer code has already been taken.',
            'name.required' => 'The offer name is required.',
            'type_id.required' => 'The offer type is required.',
            'type_id.exists' => 'The selected offer type is invalid.',
            'amount.required' => 'The usage count is required.',
            'amount.integer' => 'The usage count must be an integer.',
            'amount.min' => 'The usage count cannot be negative.',
            'value.required' => 'The offer value is required.',
            'value.numeric' => 'The offer value must be a number.',
            'value.min' => 'The offer value cannot be negative.',
            'minimum_total.required' => 'The minimum total is required.',
            'minimum_total.numeric' => 'The minimum total must be a number.',
            'minimum_total.min' => 'The minimum total cannot be negative.',
            'starting_date.required' => 'The starting date is required.',
            'starting_date.date' => 'The starting date is invalid.',
            'ended_date.required' => 'The ending date is required.',
            'ended_date.date' => 'The ending date is invalid.',
            'ended_date.after_or_equal' => 'The ending date must not be before the starting date.',
            'vendor_id.required' => 'The vendor is required.',
            'vendor_id.exists' => 'The selected vendor is inactive or does not exist.',
            'status.boolean' => 'The offer status is invalid.',
            'admin_status.exists' => 'The selected approval status is invalid.',
            'product_ids.array' => 'The selected products are invalid.',
            'product_ids.*.integer' => 'The selected product is invalid.',
            'product_ids.*.distinct' => 'The selected product is duplicated.',
        ];
    }
}
