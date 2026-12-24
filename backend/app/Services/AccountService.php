<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class AccountService
{
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            // Only explicitly validated fields reach create(), so system fields stay untouched.
            $user = User::create([
                'full_name' => $data['full_name'],
                'mobile_no' => $data['mobile_no'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'], // Hashed by the User model "hashed" cast.
            ]);

            // New self-registered accounts always get the web-guard User role, never a higher one.
            $user->assignRole(Role::findByName('User', 'web'));

            return $user;
        });
    }

    public function verify(User $user, OtpService $otp, array $data): bool
    {
        return DB::transaction(function () use ($user, $otp, $data): bool {
            if (! $otp->consume($user, 'register', $data['code'])) {
                return false;
            }

            $user->forceFill([
                'mobile_verified_at' => now(),
                'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
            ])->save();

            return true;
        });
    }

    public function reset(User $user, OtpService $otp, array $data): bool
    {
        return DB::transaction(function () use ($user, $otp, $data): bool {
            if (! $otp->consume($user, 'reset', $data['code'])) {
                return false;
            }

            $user->forceFill(['password' => $data['password']])->save();
            $user->tokens()->delete();

            return true;
        });
    }

    public function change(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $user->forceFill(['password' => $data['password']])->save();
            $user->tokens()->delete();
        });
    }

    public function close(int $userId, array $data): void
    {
        DB::transaction(function () use ($userId, $data) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            abort_unless($user->hasRole('User', 'web') && $user->roles()->count() === 1, 403);
            if (! Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => ['Invalid password.']]);
            }
            $active = $user->id;
            abort_if(DB::table('pm_orders as o')->join('pm_order_status as s', 's.id', '=', 'o.last_status')->where('o.buyer_id', $active)->whereNotIn('s.code', ['cancelled', 'delivered'])->exists(), 409);
            $user->tokens()->delete();
            $user->delete();
        });
    }
}
