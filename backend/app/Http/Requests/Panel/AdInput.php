<?php

namespace App\Http\Requests\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateAd(Request $request, bool $isAdmin, ?object $ad): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starting_date' => ['required', 'date'],
            'ended_date' => ['required', 'date', 'after_or_equal:starting_date'],
            'status' => ['nullable', 'boolean'],
        ];

        if ($isAdmin) {
            $rules['vendor_id'] = [
                $ad === null ? 'required' : 'nullable',
                'integer',
                // Ads may only belong to an active vendor of an active vendor type.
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

        return $request->validate($rules, $this->validationMessages());
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'name.required' => 'اسم الإعلان مطلوب.',
                'name.max' => 'اسم الإعلان طويل جداً.',
                'description.max' => 'الوصف طويل جداً.',
                'starting_date.required' => 'تاريخ البداية مطلوب.',
                'starting_date.date' => 'تاريخ البداية غير صالح.',
                'ended_date.required' => 'تاريخ الانتهاء مطلوب.',
                'ended_date.date' => 'تاريخ الانتهاء غير صالح.',
                'ended_date.after_or_equal' => 'تاريخ الانتهاء يجب ألا يسبق تاريخ البداية.',
                'vendor_id.required' => 'المتجر مطلوب.',
                'vendor_id.exists' => 'المتجر المحدد غير نشط أو غير موجود.',
                'status.boolean' => 'حالة الإعلان غير صالحة.',
                'admin_status.exists' => 'حالة الموافقة المحددة غير صالحة.',
            ];
        }

        return [
            'name.required' => 'The ad name is required.',
            'name.max' => 'The ad name is too long.',
            'description.max' => 'The description is too long.',
            'starting_date.required' => 'The starting date is required.',
            'starting_date.date' => 'The starting date is invalid.',
            'ended_date.required' => 'The ending date is required.',
            'ended_date.date' => 'The ending date is invalid.',
            'ended_date.after_or_equal' => 'The ending date must not be before the starting date.',
            'vendor_id.required' => 'The vendor is required.',
            'vendor_id.exists' => 'The selected vendor is inactive or does not exist.',
            'status.boolean' => 'The ad status is invalid.',
            'admin_status.exists' => 'The selected approval status is invalid.',
        ];
    }
}
