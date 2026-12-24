<?php

namespace App\Http\Requests\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class VendorInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateVendor(Request $request, ?Vendor $vendor): array
    {
        // Accept either lookup ids or seeded lookup codes from clients.
        if (! $request->filled('type_id') && $request->filled('type')) {
            $request->merge([
                'type_id' => DB::table('vn_types_of_vendors')->where('code', $request->input('type'))->value('id'),
            ]);
        }

        if (! $request->filled('status_id') && $request->filled('status')) {
            $request->merge([
                'status_id' => DB::table('vn_vendors_status')->where('code', $request->input('status'))->value('id'),
            ]);
        }

        // Accept either location[lat]/location[lng] or flat lat/lng inputs.
        if (! $request->filled('lat') && ! $request->filled('lng') && is_array($request->input('location'))) {
            $location = $request->input('location');
            $request->merge([
                'lat' => $location['lat'] ?? null,
                'lng' => $location['lng'] ?? null,
            ]);
        }

        // Normalize product_code_prefix to uppercase if provided.
        if ($request->filled('product_code_prefix') && is_string($request->input('product_code_prefix'))) {
            $request->merge([
                'product_code_prefix' => strtoupper(trim($request->input('product_code_prefix'))),
            ]);
        }

        // Normalize HTML time inputs (H:i) to the database time format (H:i:s).
        foreach (['starting_time', 'closing_time'] as $field) {
            $value = $request->input($field);

            if (is_string($value) && preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
                $request->merge([$field => $value.':00']);
            }
        }

        $vendorId = $vendor?->id;

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'product_code_prefix' => [
                'nullable',
                'string',
                'size:4',
                'regex:/^[A-Z]{4}$/',
                Rule::unique('vn_vendors', 'product_code_prefix')->ignore($vendorId),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'type_id' => ['required', 'integer', Rule::exists('vn_types_of_vendors', 'id')],
            'status_id' => ['required', 'integer', Rule::exists('vn_vendors_status', 'id')],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('vn_vendors', 'id')->whereNull('deleted_at'),
            ],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('um_users', 'id')->whereNull('deleted_at'),
            ],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'maximum_distance' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'starting_time' => ['required', 'date_format:H:i:s'],
            'closing_time' => ['required', 'date_format:H:i:s'],
        ], $this->validationMessages());

        $owner = User::query()->find($data['user_id']);

        // Vendor records may only link to accounts holding the web Vendor role.
        if ($owner === null || ! $owner->hasRole('Vendor', 'web')) {
            throw ValidationException::withMessages([
                'user_id' => [$this->panel->isArabic()
                    ? 'يجب ربط المتجر بحساب يحمل دور البائع.'
                    : 'The vendor must be linked to an account with the Vendor role.'],
            ]);
        }

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($vendor !== null && $parentId !== null
            && ($parentId === $vendor->id || in_array($parentId, $this->panel->descendantIds($vendor->id), true))) {
            throw ValidationException::withMessages([
                'parent_id' => [$this->panel->isArabic()
                    ? 'لا يمكن أن يكون المتجر أباً لنفسه أو لمتجر تابع له.'
                    : 'A vendor cannot be its own parent or a descendant of itself.'],
            ]);
        }

        return $data;
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'company_name.required' => 'اسم المتجر مطلوب.',
                'company_name.string' => 'اسم المتجر غير صالح.',
                'company_name.max' => 'اسم المتجر طويل جداً.',
                'product_code_prefix.size' => 'بادئة رمز المنتج يجب أن تتكون من 4 أحرف إنجليزية.',
                'product_code_prefix.regex' => 'بادئة رمز المنتج يجب أن تكون 4 أحرف إنجليزية كبيرة مثل MZAJ.',
                'product_code_prefix.unique' => 'بادئة رمز المنتج مستخدمة لمتجر آخر بالفعل.',
                'description.required' => 'الوصف مطلوب.',
                'description.string' => 'الوصف غير صالح.',
                'description.max' => 'الوصف طويل جداً.',
                'type_id.required' => 'نوع المتجر مطلوب.',
                'type_id.integer' => 'نوع المتجر غير صالح.',
                'type_id.exists' => 'نوع المتجر المحدد غير صالح.',
                'status_id.required' => 'حالة المتجر مطلوبة.',
                'status_id.integer' => 'حالة المتجر غير صالحة.',
                'status_id.exists' => 'حالة المتجر المحددة غير صالحة.',
                'parent_id.integer' => 'المتجر الأب غير صالح.',
                'parent_id.exists' => 'المتجر الأب المحدد غير موجود.',
                'user_id.required' => 'حساب البائع مطلوب.',
                'user_id.integer' => 'حساب البائع غير صالح.',
                'user_id.exists' => 'حساب البائع المحدد غير موجود.',
                'lat.required' => 'خط العرض مطلوب.',
                'lat.numeric' => 'خط العرض غير صالح.',
                'lat.between' => 'خط العرض يجب أن يكون بين -90 و90.',
                'lng.required' => 'خط الطول مطلوب.',
                'lng.numeric' => 'خط الطول غير صالح.',
                'lng.between' => 'خط الطول يجب أن يكون بين -180 و180.',
                'maximum_distance.required' => 'أقصى مسافة مطلوبة.',
                'maximum_distance.numeric' => 'أقصى مسافة غير صالحة.',
                'maximum_distance.min' => 'أقصى مسافة يجب ألا تكون سالبة.',
                'maximum_distance.max' => 'أقصى مسافة كبيرة جداً.',
                'starting_time.required' => 'وقت الافتتاح مطلوب.',
                'starting_time.date_format' => 'صيغة وقت الافتتاح غير صحيحة.',
                'closing_time.required' => 'وقت الإغلاق مطلوب.',
                'closing_time.date_format' => 'صيغة وقت الإغلاق غير صحيحة.',
            ];
        }

        return [
            'company_name.required' => 'The company name is required.',
            'company_name.string' => 'The company name is invalid.',
            'company_name.max' => 'The company name is too long.',
            'product_code_prefix.size' => 'The product code prefix must be exactly 4 letters.',
            'product_code_prefix.regex' => 'The product code prefix must be 4 uppercase English letters (e.g. MZAJ).',
            'product_code_prefix.unique' => 'The product code prefix is already used by another vendor.',
            'description.required' => 'The description is required.',
            'description.string' => 'The description is invalid.',
            'description.max' => 'The description is too long.',
            'type_id.required' => 'The vendor type is required.',
            'type_id.integer' => 'The vendor type is invalid.',
            'type_id.exists' => 'The selected vendor type is invalid.',
            'status_id.required' => 'The vendor status is required.',
            'status_id.integer' => 'The vendor status is invalid.',
            'status_id.exists' => 'The selected vendor status is invalid.',
            'parent_id.integer' => 'The parent vendor is invalid.',
            'parent_id.exists' => 'The selected parent vendor does not exist.',
            'user_id.required' => 'The vendor account is required.',
            'user_id.integer' => 'The vendor account is invalid.',
            'user_id.exists' => 'The selected vendor account does not exist.',
            'lat.required' => 'The latitude is required.',
            'lat.numeric' => 'The latitude is invalid.',
            'lat.between' => 'The latitude must be between -90 and 90.',
            'lng.required' => 'The longitude is required.',
            'lng.numeric' => 'The longitude is invalid.',
            'lng.between' => 'The longitude must be between -180 and 180.',
            'maximum_distance.required' => 'The maximum distance is required.',
            'maximum_distance.numeric' => 'The maximum distance is invalid.',
            'maximum_distance.min' => 'The maximum distance must not be negative.',
            'maximum_distance.max' => 'The maximum distance is too large.',
            'starting_time.required' => 'The opening time is required.',
            'starting_time.date_format' => 'The opening time format is invalid.',
            'closing_time.required' => 'The closing time is required.',
            'closing_time.date_format' => 'The closing time format is invalid.',
        ];
    }
}
