<?php

namespace App\Services\Panel;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AccountManagement
{
    public function updatePassword(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $user->forceFill(['password' => $data['password']])->save();
            $user->tokens()->delete();
        });
    }
}
