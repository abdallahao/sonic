<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        $this->applyLocale($request);

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->applyLocale($request);

        $data = $request->validate([
            'mobile_no' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('mobile_no', $data['mobile_no'])->first();

        // One generic failure keeps account existence, status, and role private.
        if (! $user
            || ! Hash::check($data['password'], $user->password)
            || ! $user->isActive()
            || ! $this->hasPanelRole($user)) {
            throw ValidationException::withMessages([
                'mobile_no' => [app()->getLocale() === 'ar'
                    ? 'بيانات الدخول غير صحيحة أو الحساب غير مصرح له.'
                    : 'The provided credentials are incorrect.'],
            ]);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function index(Request $request): View
    {
        $this->applyLocale($request);

        $user = $request->user('web');
        $role = $user->roles()
            ->where('guard_name', 'web')
            ->whereIn('name', ['Admin', 'Vendor', 'VendorStaff'])
            ->value('name');

        return view('dashboard', [
            'user' => $user,
            'role' => $role,
        ]);
    }

    public function language(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);

        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        return redirect()->back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function applyLocale(Request $request): string
    {
        $locale = $request->session()->get('locale', 'ar');
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';

        app()->setLocale($locale);
        view()->share([
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
        ]);

        return $locale;
    }

    private function hasPanelRole(User $user): bool
    {
        return $user->roles()
            ->where('guard_name', 'web')
            ->whereIn('name', ['Admin', 'Vendor', 'VendorStaff'])
            ->exists();
    }
}
