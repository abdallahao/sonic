<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\AccountManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly AccountManagement $management) {}

    public function edit(Request $request): View
    {
        return view('account', [
            'user' => $request->user('web'),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $isAr = app()->getLocale() === 'ar';

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->validationMessages($isAr));

        $user = $request->user('web');

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [$isAr ? 'كلمة المرور الحالية غير صحيحة.' : 'The current password is incorrect.'],
            ]);
        }

        // Password change and token revocation commit together so old tokens never outlive it.
        $this->management->updatePassword($user, $data);

        return redirect()->route('account')->with(
            'status',
            $isAr ? 'تم تغيير كلمة المرور وإلغاء رموز الوصول النشطة.' : 'Password changed and active access tokens revoked.'
        );
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(bool $isAr): array
    {
        if ($isAr) {
            return [
                'current_password.required' => 'كلمة المرور الحالية مطلوبة.',
                'current_password.string' => 'كلمة المرور الحالية غير صالحة.',
                'password.required' => 'كلمة المرور الجديدة مطلوبة.',
                'password.string' => 'كلمة المرور الجديدة غير صالحة.',
                'password.min' => 'يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل.',
                'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            ];
        }

        return [
            'current_password.required' => 'The current password is required.',
            'current_password.string' => 'The current password is invalid.',
            'password.required' => 'The new password is required.',
            'password.string' => 'The new password is invalid.',
            'password.min' => 'The new password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}
