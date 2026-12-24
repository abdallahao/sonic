<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PasswordChangeRequest;
use App\Http\Requests\Api\PasswordForgotRequest;
use App\Http\Requests\Api\PasswordResetRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function __construct(private readonly AccountService $service) {}

    // Dedicated purpose keeps reset codes separate from signup verification codes.
    private const PURPOSE = 'reset';

    public function forgot(PasswordForgotRequest $request, OtpService $otp): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('mobile_normalized', Phone::normalized($data['mobile_no']))->first();

        // Always return the same reply so account existence and cooldown stay private.
        if ($user) {
            $otp->issue($user, self::PURPOSE);
        }

        return response()->json([
            'message' => 'If the mobile number is registered, a reset code has been sent.',
        ]);
    }

    public function reset(PasswordResetRequest $request, OtpService $otp): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('mobile_normalized', Phone::normalized($data['mobile_no']))->first();

        // Consume the reset code and change the password together; revoke every existing token.
        $reset = $user !== null && $this->service->reset($user, $otp, $data);

        if (! $reset) {
            return response()->json(['message' => 'Invalid reset code.'], 422);
        }

        return response()->json(['message' => 'Password reset.']);
    }

    public function change(PasswordChangeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        // Change and revocation commit together so old sessions never outlive the new password.
        $this->service->change($user, $data);

        return response()->json(['message' => 'Password changed.']);
    }
}
