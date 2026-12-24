<?php

namespace App\Http\Requests\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SubVendorInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateBranch(Request $request, bool $isAdmin, ?Vendor $branch): array
    {
        // Accept either location[lat]/location[lng] or flat lat/lng inputs.
        if (! $request->filled('lat') && ! $request->filled('lng') && is_array($request->input('location'))) {
            $location = $request->input('location');
            $request->merge([
                'lat' => $location['lat'] ?? null,
                'lng' => $location['lng'] ?? null,
            ]);
        }

        // Normalize HTML time inputs (H:i) to the database time format (H:i:s).
        foreach (['starting_time', 'closing_time'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
                $request->merge([$field => $value.':00']);
            }
        }

        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'maximum_distance' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'starting_time' => ['required', 'date_format:H:i:s'],
            'closing_time' => ['required', 'date_format:H:i:s'],
            'is_primary' => ['nullable', 'boolean'],
        ];

        if ($isAdmin) {
            $rules += [
                'parent_id' => [
                    'required',
                    'integer',
                    Rule::exists('vn_vendors', 'id')->whereNull('deleted_at'),
                ],
                'user_id' => [
                    'required',
                    'integer',
                    Rule::exists('um_users', 'id')->whereNull('deleted_at'),
                ],
                'type_id' => ['required', 'integer', Rule::exists('vn_types_of_vendors', 'id')],
                'status_id' => ['required', 'integer', Rule::exists('vn_vendors_status', 'id')],
            ];
        }

        $data = $request->validate($rules, $this->validationMessages());
        $data['is_primary'] = $request->boolean('is_primary');

        if (! $isAdmin) {
            return $data;
        }

        $owner = User::query()->find($data['user_id']);
        // Branches may only link to accounts holding the web Vendor role.
        if ($owner === null || ! $owner->hasRole('Vendor', 'web')) {
            throw ValidationException::withMessages([
                'user_id' => [$this->panel->isArabic()
                    ? 'يجب ربط الفرع بحساب يحمل دور البائع.'
                    : 'The branch must be linked to an account with the Vendor role.'],
            ]);
        }

        $parentId = (int) $data['parent_id'];
        if ($branch !== null
            && ($parentId === (int) $branch->id || in_array($parentId, $this->panel->descendantIds((int) $branch->id), true))) {
            throw ValidationException::withMessages([
                'parent_id' => [$this->panel->isArabic()
                    ? 'لا يمكن أن يكون الفرع أباً لنفسه أو لفرع تابع له.'
                    : 'A branch cannot be its own parent or a descendant of itself.'],
            ]);
        }

        return $data;
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'company_name.required' => 'اسم الفرع مطلوب.',
                'company_name.string' => 'اسم الفرع غير صالح.',
                'company_name.max' => 'اسم الفرع طويل جداً.',
                'description.required' => 'الوصف مطلوب.',
                'description.string' => 'الوصف غير صالح.',
                'description.max' => 'الوصف طويل جداً.',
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
                'parent_id.required' => 'المتجر الأب مطلوب.',
                'parent_id.integer' => 'المتجر الأب غير صالح.',
                'parent_id.exists' => 'المتجر الأب المحدد غير موجود.',
                'user_id.required' => 'حساب البائع مطلوب.',
                'user_id.integer' => 'حساب البائع غير صالح.',
                'user_id.exists' => 'حساب البائع المحدد غير موجود.',
                'type_id.required' => 'نوع الفرع مطلوب.',
                'type_id.integer' => 'نوع الفرع غير صالح.',
                'type_id.exists' => 'نوع الفرع المحدد غير صالح.',
                'status_id.required' => 'حالة الفرع مطلوبة.',
                'status_id.integer' => 'حالة الفرع غير صالحة.',
                'status_id.exists' => 'حالة الفرع المحددة غير صالحة.',
            ];
        }

        return [
            'company_name.required' => 'The branch name is required.',
            'company_name.string' => 'The branch name is invalid.',
            'company_name.max' => 'The branch name is too long.',
            'description.required' => 'The description is required.',
            'description.string' => 'The description is invalid.',
            'description.max' => 'The description is too long.',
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
            'parent_id.required' => 'The parent vendor is required.',
            'parent_id.integer' => 'The parent vendor is invalid.',
            'parent_id.exists' => 'The selected parent vendor does not exist.',
            'user_id.required' => 'The vendor account is required.',
            'user_id.integer' => 'The vendor account is invalid.',
            'user_id.exists' => 'The selected vendor account does not exist.',
            'type_id.required' => 'The branch type is required.',
            'type_id.integer' => 'The branch type is invalid.',
            'type_id.exists' => 'The selected branch type is invalid.',
            'status_id.required' => 'The branch status is required.',
            'status_id.integer' => 'The branch status is invalid.',
            'status_id.exists' => 'The selected branch status is invalid.',
        ];
    }
}
