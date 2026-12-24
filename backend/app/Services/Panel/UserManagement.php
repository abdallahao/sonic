<?php

namespace App\Services\Panel;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

final class UserManagement
{
    public function store(array $data, Role $role): void
    {
        DB::transaction(function () use ($data, $role): void {
            $user = new User;
            // Admin-created accounts are verified immediately; no OTP step is needed.
            $user->forceFill([
                'full_name' => $data['full_name'],
                'mobile_no' => $data['mobile_no'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'status_id' => $data['status_id'],
                'mobile_verified_at' => now(),
            ])->save();

            $user->forceFill(['staff_vendor_id' => $role->name === 'VendorStaff' ? $data['staff_vendor_id'] : null])->save();
            $user->syncRoles([$role]);
            $this->syncDriverProfile($user, $role);
        });
    }

    public function update(User $user, array $data, Role $role): void
    {
        DB::transaction(function () use ($user, $data, $role): void {
            $attributes = [
                'full_name' => $data['full_name'],
                'mobile_no' => $data['mobile_no'],
                'email' => $data['email'] ?? null,
                'status_id' => $data['status_id'],
            ];

            if (! empty($data['password'])) {
                $attributes['password'] = Hash::make($data['password']);
            }

            $user->forceFill($attributes)->save();
            $user->forceFill(['staff_vendor_id' => $role->name === 'VendorStaff' ? $data['staff_vendor_id'] : null])->save();
            $user->syncRoles([$role]);

            if (DB::table('um_users_status')->where('id', $user->status_id)->value('code') !== 'active') {
                $user->tokens()->delete();
            }

            $this->syncDriverProfile($user, $role);
        });
    }

    public function destroy(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->syncDriverProfile($user, null);
            $user->delete();
            $user->tokens()->delete();
        });
    }

    private function syncDriverProfile(User $user, ?Role $role): void
    {
        $active = $role?->name === 'Driver'
            && DB::table('um_users_status')->where('id', $user->status_id)->value('code') === 'active';
        $driver = Driver::withTrashed()->where('user_id', $user->id)->lockForUpdate()->first();

        if (! $active && ! $driver) {
            return;
        }

        $statuses = DB::table('dr_drivers_status')->pluck('id', 'code');
        if ($driver && $driver->status_id == $statuses->get('suspended')) {
            // Updating account details must never lift a separate driver suspension.
            $driver->forceFill(['is_online' => false, 'deactivated' => $driver->deactivated ?? now()])->save();

            return;
        }

        if (! $active) {
            $driver->forceFill([
                'is_online' => false,
                'status_id' => $statuses['inactive'],
                'deactivated' => $driver->deactivated ?? now(),
            ])->save();

            return;
        }

        if (! $driver) {
            // Required license columns stay ineligible until the real details are recorded.
            $driver = new Driver;
            $driver->forceFill([
                'user_id' => $user->id,
                'driving_license_no' => 'PENDING-USER-'.$user->id,
                'driving_license_ended' => '1970-01-01',
                'is_online' => false,
                'type_id' => DB::table('dr_drivers_types')->orderBy('id')->firstOrFail()->id,
            ]);
        } elseif ($driver->trashed()) {
            $driver->is_online = false;
            $driver->restore();
        }

        $driver->forceFill(['status_id' => $statuses['active'], 'deactivated' => null])->save();
    }

    public function validateUser(Request $request, ?User $user): array
    {
        // Accept either the lookup id or the seeded status code.
        if (! $request->filled('status_id') && $request->filled('status')) {
            $request->merge([
                'status_id' => DB::table('um_users_status')
                    ->where('code', $request->input('status'))
                    ->value('id'),
            ]);
        }

        $userId = $user?->id;

        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'mobile_no' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9]{7,15}$/',
                Rule::unique('um_users', 'mobile_no')->ignore($userId),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('um_users', 'email')->ignore($userId),
            ],
            'staff_vendor_id' => ['exclude_unless:role,VendorStaff', 'required', 'integer', Rule::exists('vn_vendors', 'id')->whereNull('deleted_at')->whereNull('parent_id')],
            'role' => [
                'required',
                'string',
                Rule::exists('um_roles', 'name')->where(fn ($query) => $query->where('guard_name', 'web')),
            ],
            'status_id' => ['required', 'integer', Rule::exists('um_users_status', 'id')],
            'password' => [$user === null ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
        ], $this->validationMessages());
    }

    public function statuses(): Collection
    {
        return DB::table('um_users_status')->orderBy('id')->get();
    }

    public function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    private function validationMessages(): array
    {
        if ($this->isArabic()) {
            return [
                'full_name.required' => 'الاسم الكامل مطلوب.',
                'full_name.string' => 'الاسم الكامل غير صالح.',
                'full_name.max' => 'الاسم الكامل طويل جداً.',
                'mobile_no.required' => 'رقم الجوال مطلوب.',
                'mobile_no.string' => 'رقم الجوال غير صالح.',
                'mobile_no.max' => 'رقم الجوال طويل جداً.',
                'mobile_no.regex' => 'صيغة رقم الجوال غير صحيحة.',
                'mobile_no.unique' => 'رقم الجوال مستخدم بالفعل.',
                'email.email' => 'البريد الإلكتروني غير صالح.',
                'email.max' => 'البريد الإلكتروني طويل جداً.',
                'email.unique' => 'البريد الإلكتروني مستخدم بالفعل.',
                'role.required' => 'الدور مطلوب.',
                'role.exists' => 'الدور المحدد غير صالح.',
                'status_id.required' => 'الحالة مطلوبة.',
                'status_id.exists' => 'الحالة المحددة غير صالحة.',
                'password.required' => 'كلمة المرور مطلوبة.',
                'password.min' => 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.',
                'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            ];
        }

        return [
            'full_name.required' => 'The full name is required.',
            'full_name.string' => 'The full name is invalid.',
            'full_name.max' => 'The full name is too long.',
            'mobile_no.required' => 'The mobile number is required.',
            'mobile_no.string' => 'The mobile number is invalid.',
            'mobile_no.max' => 'The mobile number is too long.',
            'mobile_no.regex' => 'The mobile number format is invalid.',
            'mobile_no.unique' => 'The mobile number has already been taken.',
            'email.email' => 'The email address is invalid.',
            'email.max' => 'The email address is too long.',
            'email.unique' => 'The email address has already been taken.',
            'role.required' => 'The role is required.',
            'role.exists' => 'The selected role is invalid.',
            'status_id.required' => 'The status is required.',
            'status_id.exists' => 'The selected status is invalid.',
            'password.required' => 'The password is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}
