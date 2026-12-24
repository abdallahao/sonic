<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OtpResendRequest;
use App\Http\Requests\Api\OtpVerifyRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;

class OtpController extends Controller
{
    public function __construct(private readonly AccountService $service) {}

    // Same purpose Registration issues under, so codes stay scoped to signup.
    private const PURPOSE = 'register';

    public function resend(OtpResendRequest $request, OtpService $otp): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()
            ->where('mobile_normalized', Phone::normalized($data['mobile_no']))
            ->whereNull('mobile_verified_at')
            ->first();

        if (! $user) {
            return response()->json(['message' => 'No pending verification for this mobile number.'], 422);
        }

        // Service enforces the per-user cooldown and returns null while it is active.
        if ($otp->issue($user, self::PURPOSE) === null) {
            return response()->json(['message' => 'Please wait before requesting another code.'], 429);
        }

        return response()->json(['message' => 'Verification code sent.']);
    }

    public function verify(OtpVerifyRequest $request, OtpService $otp): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()
            ->where('mobile_normalized', Phone::normalized($data['mobile_no']))
            ->whereNull('mobile_verified_at')
            ->first();

        if (! $user) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        // Consume and activation commit together so a verified code never leaves a half-active user.
        $verified = $this->service->verify($user, $otp, $data);

        if (! $verified) {
            // Covers wrong, expired, exhausted, already-used, and replayed codes.
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        return response()->json(['message' => 'Mobile number verified.']);
    }
}
