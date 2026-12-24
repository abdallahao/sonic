<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['id' => $user->id, 'full_name' => $user->full_name, 'roles' => $user->getRoleNames()->values()]);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->profile($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            // Names, address, and email are the only client-editable profile fields.
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'first_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('um_users', 'email')->ignore($user->id)],
            // Privilege and identity fields must never be changed through the profile.
            'status' => ['missing'],
            'status_id' => ['missing'],
            'role' => ['missing'],
            'roles' => ['missing'],
            'mobile' => ['missing'],
            'mobile_no' => ['missing'],
            'mobile_verified_at' => ['missing'],
        ]);

        $emailChanged = array_key_exists('email', $data) && $data['email'] !== $user->email;

        // Only validated whitelist keys are assigned, then email verification is cleared on change.
        $user->forceFill($data);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        return response()->json($this->profile($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user): array
    {
        return (new UserResource($user))->resolve();
    }
}
