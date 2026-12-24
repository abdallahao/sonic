<?php

namespace App\Services\Panel;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DriverManagement
{
    public function store(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $driver = new Driver;
            $driver->forceFill($this->attributes($data) + [
                // Mirrors the schema convention: deactivated is null only while active.
                'deactivated' => $this->statusCode($data['status_id']) === 'active' ? null : now(),
            ])->save();
        });
    }

    public function update(Driver $driver, array $data): void
    {
        DB::transaction(function () use ($driver, $data): void {
            $driver->forceFill($this->attributes($data) + [
                'deactivated' => $this->statusCode($data['status_id']) === 'active'
                    ? null
                    : ($driver->deactivated ?? now()),
            ])->save();
        });
    }

    public function destroy(Driver $driver): void
    {
        DB::transaction(function () use ($driver): void {
            $driver->delete();
        });
    }

    public function validateDriver(Request $request, ?Driver $driver): array
    {
        // Accept either lookup ids or seeded lookup codes from clients.
        if (! $request->filled('type_id') && $request->filled('type')) {
            $request->merge([
                'type_id' => DB::table('dr_drivers_types')->where('code', $request->input('type'))->value('id'),
            ]);
        }

        if (! $request->filled('status_id') && $request->filled('status')) {
            $request->merge([
                'status_id' => DB::table('dr_drivers_status')->where('code', $request->input('status'))->value('id'),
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

        $driverId = $driver?->id;

        $data = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('um_users', 'id')->whereNull('deleted_at'),
                Rule::unique('dr_drivers', 'user_id')->ignore($driverId),
            ],
            'driving_license_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dr_drivers', 'driving_license_no')->ignore($driverId),
            ],
            'driving_license_ended' => ['required', 'date', 'after_or_equal:today'],
            'type_id' => ['required', 'integer', Rule::exists('dr_drivers_types', 'id')],
            'status_id' => ['required', 'integer', Rule::exists('dr_drivers_status', 'id')],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], $this->validationMessages());

        $owner = User::query()->find($data['user_id']);

        // Driver records may only link to accounts holding the web Driver role.
        if ($owner === null || ! $owner->hasRole('Driver', 'web')) {
            throw ValidationException::withMessages([
                'user_id' => [$this->isArabic()
                    ? 'يجب ربط السائق بحساب يحمل دور السائق.'
                    : 'The driver must be linked to an account with the Driver role.'],
            ]);
        }

        return $data;
    }

    private function attributes(array $data): array
    {
        return [
            'user_id' => $data['user_id'],
            'driving_license_no' => $data['driving_license_no'],
            'driving_license_ended' => $data['driving_license_ended'],
            'location' => [
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
            ],
            'type_id' => $data['type_id'],
            'status_id' => $data['status_id'],
        ];
    }

    public function types(): Collection
    {
        return DB::table('dr_drivers_types')->orderBy('name')->get();
    }

    public function statuses(): Collection
    {
        return DB::table('dr_drivers_status')->orderBy('id')->get();
    }

    private function statusCode(int $statusId): ?string
    {
        return DB::table('dr_drivers_status')->where('id', $statusId)->value('code');
    }

    public function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    private function validationMessages(): array
    {
        if ($this->isArabic()) {
            return [
                'user_id.required' => 'حساب السائق مطلوب.',
                'user_id.integer' => 'حساب السائق غير صالح.',
                'user_id.exists' => 'حساب السائق المحدد غير موجود.',
                'user_id.unique' => 'هذا الحساب مرتبط بسائق آخر بالفعل.',
                'driving_license_no.required' => 'رقم رخصة القيادة مطلوب.',
                'driving_license_no.string' => 'رقم رخصة القيادة غير صالح.',
                'driving_license_no.max' => 'رقم رخصة القيادة طويل جداً.',
                'driving_license_no.unique' => 'رقم رخصة القيادة مستخدم بالفعل.',
                'driving_license_ended.required' => 'تاريخ انتهاء الرخصة مطلوب.',
                'driving_license_ended.date' => 'تاريخ انتهاء الرخصة غير صالح.',
                'driving_license_ended.after_or_equal' => 'تاريخ انتهاء الرخصة يجب ألا يكون في الماضي.',
                'type_id.required' => 'نوع السائق مطلوب.',
                'type_id.integer' => 'نوع السائق غير صالح.',
                'type_id.exists' => 'نوع السائق المحدد غير صالح.',
                'status_id.required' => 'حالة السائق مطلوبة.',
                'status_id.integer' => 'حالة السائق غير صالحة.',
                'status_id.exists' => 'حالة السائق المحددة غير صالحة.',
                'lat.required' => 'خط العرض مطلوب.',
                'lat.numeric' => 'خط العرض غير صالح.',
                'lat.between' => 'خط العرض يجب أن يكون بين -90 و90.',
                'lng.required' => 'خط الطول مطلوب.',
                'lng.numeric' => 'خط الطول غير صالح.',
                'lng.between' => 'خط الطول يجب أن يكون بين -180 و180.',
            ];
        }

        return [
            'user_id.required' => 'The driver account is required.',
            'user_id.integer' => 'The driver account is invalid.',
            'user_id.exists' => 'The selected driver account does not exist.',
            'user_id.unique' => 'This account is already linked to another driver.',
            'driving_license_no.required' => 'The driving license number is required.',
            'driving_license_no.string' => 'The driving license number is invalid.',
            'driving_license_no.max' => 'The driving license number is too long.',
            'driving_license_no.unique' => 'The driving license number is already in use.',
            'driving_license_ended.required' => 'The license expiry date is required.',
            'driving_license_ended.date' => 'The license expiry date is invalid.',
            'driving_license_ended.after_or_equal' => 'The license expiry date must not be in the past.',
            'type_id.required' => 'The driver type is required.',
            'type_id.integer' => 'The driver type is invalid.',
            'type_id.exists' => 'The selected driver type is invalid.',
            'status_id.required' => 'The driver status is required.',
            'status_id.integer' => 'The driver status is invalid.',
            'status_id.exists' => 'The selected driver status is invalid.',
            'lat.required' => 'The latitude is required.',
            'lat.numeric' => 'The latitude is invalid.',
            'lat.between' => 'The latitude must be between -90 and 90.',
            'lng.required' => 'The longitude is required.',
            'lng.numeric' => 'The longitude is invalid.',
            'lng.between' => 'The longitude must be between -180 and 180.',
        ];
    }
}
