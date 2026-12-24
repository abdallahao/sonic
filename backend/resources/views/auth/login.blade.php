@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $dir = $isAr ? 'rtl' : 'ltr';
    $t = $isAr ? [
        'title' => 'تسجيل الدخول | Sonic',
        'tagline' => 'منصة Sonic لإدارة الطلبات والمتاجر والتوصيل',
        'feature_1' => 'لوحة تحكم موحدة للإدارة والشركاء',
        'feature_2' => 'متابعة الطلبات والمتاجر في مكان واحد',
        'feature_3' => 'واجهة سريعة ومتجاوبة بالعربية والإنجليزية',
        'heading' => 'تسجيل الدخول',
        'subheading' => 'أدخل بيانات حسابك للوصول إلى لوحة التحكم.',
        'mobile' => 'رقم الجوال',
        'mobile_placeholder' => '05XXXXXXXX',
        'password' => 'كلمة المرور',
        'password_placeholder' => 'أدخل كلمة المرور',
        'remember' => 'تذكرني',
        'submit' => 'دخول إلى لوحة التحكم',
        'language' => 'اللغة',
        'arabic' => 'العربية',
        'english' => 'English',
        'skip' => 'تخطَّ إلى نموذج تسجيل الدخول',
        'error_title' => 'تعذر تسجيل الدخول',
        'role_note' => 'متاح لحسابات الإدارة والمتاجر النشطة فقط.',
        'security' => 'اتصال محمي ومحاولات دخول محدودة',
    ] : [
        'title' => 'Sign in | Sonic',
        'tagline' => 'Sonic platform for orders, vendors, and delivery',
        'feature_1' => 'One dashboard for admins and partners',
        'feature_2' => 'Track orders and vendors in one place',
        'feature_3' => 'Fast, responsive Arabic and English UI',
        'heading' => 'Sign in',
        'subheading' => 'Enter your account details to access the dashboard.',
        'mobile' => 'Mobile number',
        'mobile_placeholder' => '05XXXXXXXX',
        'password' => 'Password',
        'password_placeholder' => 'Enter your password',
        'remember' => 'Remember me',
        'submit' => 'Sign in to dashboard',
        'language' => 'Language',
        'arabic' => 'العربية',
        'english' => 'English',
        'skip' => 'Skip to sign-in form',
        'error_title' => 'Sign-in failed',
        'role_note' => 'Available to active Admin and Vendor accounts only.',
        'security' => 'Secure connection and limited login attempts',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1340">
    <title>{{ $t['title'] }}</title>
    @include('layouts.favicon')
    @include('layouts.theme')
    <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('sonic.css') }}">
</head>
<body class="auth-page">
    <a class="skip-link" href="#login-form">{{ $t['skip'] }}</a>

    <main class="auth-shell">
        <section class="auth-entry" aria-labelledby="login-heading">
            <header class="auth-top">
                @include('layouts.brand', ['destination'=>'login'])
                <div class="auth-tools">
                    @include('layouts.theme-toggle')
                    @include('layouts.language')
                </div>
            </header>
            <div class="auth-card">
                <header class="auth-heading">
                    <h1 id="login-heading">{{ $t['heading'] }}</h1>
                    <p>{{ $t['subheading'] }}</p>
                </header>

                @if ($errors->any())
                    <div class="alert alert-error" role="alert" aria-live="assertive">
                        <strong>{{ $t['error_title'] }}</strong>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="login-form" class="form-stack" method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="field">
                        <label for="mobile_no">{{ $t['mobile'] }}</label>
                        <div class="control">
                            @include('layouts.icon', ['icon'=>'smartphone'])
                            <input
                                id="mobile_no"
                                name="mobile_no"
                                type="tel"
                                inputmode="tel"
                                autocomplete="username"
                                placeholder="{{ $t['mobile_placeholder'] }}"
                                value="{{ old('mobile_no') }}"
                                required
                                autofocus
                                class="input @error('mobile_no') is-invalid @enderror"
                                @error('mobile_no') aria-invalid="true" aria-describedby="mobile_no-error" @enderror
                            >
                        </div>
                        @error('mobile_no')
                            <p class="field-error" id="mobile_no-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">{{ $t['password'] }}</label>
                        <div class="control">
                            @include('layouts.icon', ['icon'=>'lock-keyhole'])
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                placeholder="{{ $t['password_placeholder'] }}"
                                required
                                class="input @error('password') is-invalid @enderror"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            >
                            <button class="reveal" type="button" aria-controls="password" aria-pressed="false"
                                    aria-label="{{ $isAr ? 'إظهار كلمة المرور' : 'Show password' }}" hidden>
                                @include('layouts.icon', ['icon'=>'eye'])
                                @include('layouts.icon', ['icon'=>'eye-off'])
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="check" for="remember">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <span>{{ $t['remember'] }}</span>
                    </label>

                    <button type="submit" class="btn btn-primary btn-block">{{ $t['submit'] }} @include('layouts.icon', ['icon'=>'arrow-right'])</button>
                </form>

            </div>
            <footer class="auth-note">@include('layouts.icon', ['icon'=>'shield-check']) {{ $t['role_note'] }}</footer>
        </section>
        <section class="auth-brand" aria-labelledby="brand-title">
            <div class="brand-copy">
                <h2 id="brand-title">{{ $t['tagline'] }}</h2>
                <p>{{ $t['feature_1'] }}</p>
            </div>
            <img class="delivery" src="{{ asset('images/delivery.webp') }}" width="1536" height="1024" alt="">
            <p class="security">@include('layouts.icon', ['icon'=>'lock-keyhole']) {{ $t['security'] }}</p>
        </section>
    </main>
    <script>
        const reveal = document.querySelector('.reveal');
        const password = document.getElementById('password');
        reveal.hidden = false;
        reveal.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            reveal.setAttribute('aria-pressed', String(show));
        });
    </script>
</body>
</html>
