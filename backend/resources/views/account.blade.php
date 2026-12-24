@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $user = $user ?? auth()->user();
    $t = $isAr ? [
        'title' => 'الحساب | Sonic',
        'eyebrow' => 'إعدادات الحساب',
        'heading' => 'تغيير كلمة المرور',
        'subtitle' => 'حدّث كلمة مرور حسابك. سيتم إلغاء رموز الوصول النشطة فوراً بعد التغيير.',
        'panel_title' => 'كلمة المرور',
        'panel_subtitle' => 'أدخل كلمة المرور الحالية ثم اختر كلمة مرور جديدة وتأكيدها.',
        'current_password' => 'كلمة المرور الحالية',
        'new_password' => 'كلمة المرور الجديدة',
        'confirm_password' => 'تأكيد كلمة المرور',
        'hint' => 'يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل.',
        'submit' => 'حفظ كلمة المرور',
        'error_title' => 'تعذر تحديث كلمة المرور',
        'back' => 'العودة إلى لوحة التحكم',
    ] : [
        'title' => 'Account | Sonic',
        'eyebrow' => 'Account settings',
        'heading' => 'Change password',
        'subtitle' => 'Update your account password. Active access tokens are revoked right after the change.',
        'panel_title' => 'Password',
        'panel_subtitle' => 'Enter your current password, then choose and confirm a new password.',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'confirm_password' => 'Confirm password',
        'hint' => 'New password must be at least 8 characters.',
        'submit' => 'Save password',
        'error_title' => 'Could not update password',
        'back' => 'Back to dashboard',
    ];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dashboard') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if (session('status'))
        <div class="alert" role="status" aria-live="polite">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel password-panel" aria-labelledby="password-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="password-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <form id="password-form" class="form-stack" method="POST" action="{{ route('account.password') }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="current_password">{{ $t['current_password'] }}</label>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="input @error('current_password') is-invalid @enderror"
                    @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
                >
                @error('current_password')
                    <p class="field-error" id="current_password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password">{{ $t['new_password'] }}</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    aria-describedby="@error('password') password-hint password-error @else password-hint @enderror"
                    class="input @error('password') is-invalid @enderror"
                    @error('password') aria-invalid="true" @enderror
                >
                <p class="page-subtitle" id="password-hint">{{ $t['hint'] }}</p>
                @error('password')
                    <p class="field-error" id="password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">{{ $t['confirm_password'] }}</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    class="input"
                >
            </div>

            <button type="submit" class="btn btn-primary">{{ $t['submit'] }}</button>
        </form>
    </section>
@endsection
