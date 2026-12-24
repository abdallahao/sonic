<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    public function __construct(private readonly AccountService $service) {}

    public function store(RegisterRequest $request, OtpService $otp): JsonResponse
    {
        $otp->ensureDelivery();
        $data = $request->validated();

        // Account and role assignment must succeed or fail together.
        $user = $this->service->register($data);

        // Send the signup code only after the account commits; user stays unverified with no status.
        $otp->issue($user, 'register');

        // mobile_verified_at stays null (OTP pending); no token is issued at registration.
        return response()->json(['id' => $user->id], 201);
    }
}
