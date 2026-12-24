<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\VendorInput;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class VendorWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VendorInput $input,
    ) {}

    public function store(Request $request): void
    {
        $this->panel->authorizeAdmin($request);

        $data = $this->input->validateVendor($request, null);

        DB::transaction(function () use ($data): void {
            $vendor = new Vendor;
            BranchRules::lock($data['parent_id'] ?? null);
            if (! empty($data['parent_id']) && ! Vendor::whereKey($data['parent_id'])->whereNull('parent_id')->exists()) {
                throw ValidationException::withMessages(['parent_id' => app()->getLocale() === 'ar'
                    ? 'لا يمكن اختيار فرع كمتجر أب. اختر متجرًا رئيسيًا.'
                    : 'A branch cannot be selected as a parent store. Choose a root store.']);
            }
            if (empty($data['parent_id']) && $this->statusCode($data['status_id']) === 'active') {
                $data['status_id'] = $this->panel->lookupId('vn_vendors_status', 'inactive');
            }
            $vendor->forceFill($this->attributes($data) + [
                // Mirrors the schema convention: deactivated is null only while active.
                'deactivated' => $this->statusCode($data['status_id']) === 'active' ? null : now(),
            ])->save();
            BranchRules::reconcile($vendor->parent_id, null, false);
        });
    }

    public function update(Request $request, Vendor $vendor): void
    {
        $this->panel->authorizeAdmin($request);

        $data = $this->input->validateVendor($request, $vendor);

        DB::transaction(function () use ($vendor, $data): void {
            $old = $vendor->parent_id;
            BranchRules::lock($old, $data['parent_id'] ?? null, $vendor->id);
            if (! empty($data['parent_id']) && ! Vendor::whereKey($data['parent_id'])->whereNull('parent_id')->exists()) {
                throw ValidationException::withMessages(['parent_id' => app()->getLocale() === 'ar'
                    ? 'لا يمكن اختيار فرع كمتجر أب. اختر متجرًا رئيسيًا.'
                    : 'A branch cannot be selected as a parent store. Choose a root store.']);
            }
            $vendor = Vendor::lockForUpdate()->findOrFail($vendor->id);
            abort_if($vendor->parent_id != $old, 409);
            $wasActive = $vendor->deactivated === null;
            $vendor->is_primary = $old && $old == ($data['parent_id'] ?? null) && $vendor->is_primary;
            $vendor->forceFill($this->attributes($data) + [
                'deactivated' => $this->statusCode($data['status_id']) === 'active'
                    ? null
                    : ($vendor->deactivated ?? now()),
            ])->save();
            if ($old && $old != $vendor->parent_id) {
                BranchRules::reconcile($old, null, $wasActive);
            }
            if (! $vendor->parent_id && ! $vendor->deactivated) {
                BranchRules::reconcile($vendor->id);
            }
            BranchRules::reconcile($vendor->parent_id, null, $wasActive && $old == $vendor->parent_id);
        });
    }

    public function destroy(Request $request, Vendor $vendor): void
    {
        $this->panel->authorizeAdmin($request);

        DB::transaction(function () use ($vendor): void {
            BranchRules::remove($vendor);
        });
    }

    private function attributes(array $data): array
    {
        $attributes = [
            'company_name' => $data['company_name'],
            'description' => $data['description'],
            'location' => [
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
            ],
            'maximum_distance' => $data['maximum_distance'],
            'starting_time' => $data['starting_time'],
            'closing_time' => $data['closing_time'],
            'parent_id' => $data['parent_id'] ?? null,
            'user_id' => $data['user_id'],
            'type_id' => $data['type_id'],
            'status_id' => $data['status_id'],
        ];

        if (Schema::hasColumn('vn_vendors', 'product_code_prefix') && array_key_exists('product_code_prefix', $data)) {
            $attributes['product_code_prefix'] = $data['product_code_prefix'] !== '' ? $data['product_code_prefix'] : null;
        }

        return $attributes;
    }

    private function statusCode(int $statusId): ?string
    {
        return DB::table('vn_vendors_status')->where('id', $statusId)->value('code');
    }
}
