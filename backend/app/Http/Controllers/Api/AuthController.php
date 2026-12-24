<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AuthLoginRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(AuthLoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('mobile_normalized', Phone::normalized($data['mobile_no']))->first();

        // One generic failure keeps account state and existence private.
        if (! $user
            || ! Hash::check($data['password'], $user->password)
            || ! $user->isVerifiedActive()
            || ! $this->hasAllowedRole($user)) {
            throw ValidationException::withMessages([
                'mobile_no' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'auth-token')->plainTextToken, 'roles' => $user->getRoleNames()->values(),
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Revoke only the bearer token used for this request.
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function hasAllowedRole(User $user): bool
    {
        // Roles are seeded on the web guard; only User and Driver may obtain tokens.
        return $user->roles()
            ->where('guard_name', 'web')
            ->whereIn('name', ['User', 'Driver'])
            ->exists();
    }
}
