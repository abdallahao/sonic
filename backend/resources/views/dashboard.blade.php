@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $user = $user ?? auth()->user();
    $roleName = $role ?? $user?->roles()
        ->where('guard_name', 'web')
        ->whereIn('name', ['Admin', 'Vendor'])
        ->value('name');
    $roleLabel = match ($roleName) {
        'Admin' => $isAr ? 'مدير' : 'Admin',
        'Vendor' => $isAr ? 'تاجر' : 'Vendor',
        default => $isAr ? 'مستخدم' : 'User',
    };
    $t = $isAr ? [
        'title' => 'لوحة التحكم | Sonic',
        'eyebrow' => 'نظرة عامة',
        'greeting' => 'مرحباً',
        'subtitle' => 'ملخص سريع لحسابك وصلاحياتك في منصة Sonic.',
        'stats_label' => 'ملخص الحساب',
        'role' => 'الدور',
        'role_hint' => 'صلاحية الوصول إلى اللوحة',
        'status' => 'حالة الحساب',
        'status_hint' => 'الحساب نشط وجاهز للاستخدام',
        'active' => 'نشط',
        'language' => 'لغة الواجهة',
        'language_hint' => 'يمكنك التبديل بين العربية والإنجليزية',
        'arabic' => 'العربية',
        'english' => 'English',
        'account_title' => 'بيانات الحساب',
        'account_subtitle' => 'المعلومات الأساسية المرتبطة بحسابك الحالي.',
        'table_caption' => 'بيانات حساب المستخدم وصلاحياته',
        'field' => 'الحقل',
        'value' => 'القيمة',
        'full_name' => 'الاسم الكامل',
        'mobile' => 'رقم الجوال',
        'account_status' => 'حالة الحساب',
        'access' => 'الوصول إلى اللوحة',
        'access_value' => 'مسموح',
        'last_section' => 'القسم الحالي',
        'last_section_value' => 'لوحة التحكم',
    ] : [
        'title' => 'Dashboard | Sonic',
        'eyebrow' => 'Overview',
        'greeting' => 'Welcome',
        'subtitle' => 'A quick summary of your account and permissions on Sonic.',
        'stats_label' => 'Account summary',
        'role' => 'Role',
        'role_hint' => 'Dashboard access level',
        'status' => 'Account status',
        'status_hint' => 'Your account is active and ready',
        'active' => 'Active',
        'language' => 'Interface language',
        'language_hint' => 'Switch between Arabic and English',
        'arabic' => 'العربية',
        'english' => 'English',
        'account_title' => 'Account details',
        'account_subtitle' => 'Core information linked to your current account.',
        'table_caption' => 'User account details and permissions',
        'field' => 'Field',
        'value' => 'Value',
        'full_name' => 'Full name',
        'mobile' => 'Mobile number',
        'account_status' => 'Account status',
        'access' => 'Dashboard access',
        'access_value' => 'Allowed',
        'last_section' => 'Current section',
        'last_section_value' => 'Dashboard',
    ];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['greeting'] }}{{ $isAr ? '،' : ',' }} <bdi>{{ $user?->full_name }}</bdi></h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <span class="badge">{{ $roleLabel }}</span>
    </header>

    <section class="stats-grid" aria-label="{{ $t['stats_label'] }}">
        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3 4 7v6c0 4.4 3.4 7.4 8 8 4.6-.6 8-3.6 8-8V7l-8-4Z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
            </span>
            <div>
                <p class="stat-label">{{ $t['role'] }}</p>
                <p class="stat-value">{{ $roleLabel }}</p>
                <p class="stat-hint">{{ $t['role_hint'] }}</p>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m8.5 12.5 2.5 2.5 4.5-5"/>
                </svg>
            </span>
            <div>
                <p class="stat-label">{{ $t['status'] }}</p>
                <p class="stat-value">{{ $t['active'] }}</p>
                <p class="stat-hint">{{ $t['status_hint'] }}</p>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
                </svg>
            </span>
            <div>
                <p class="stat-label">{{ $t['language'] }}</p>
                <p class="stat-value">{{ $isAr ? $t['arabic'] : $t['english'] }}</p>
                <p class="stat-hint">{{ $t['language_hint'] }}</p>
            </div>
        </article>
    </section>

    <section class="panel" aria-labelledby="account-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="account-panel-title">{{ $t['account_title'] }}</h2>
                <p>{{ $t['account_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['table_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['field'] }}</th>
                        <th scope="col">{{ $t['value'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">{{ $t['full_name'] }}</th>
                        <td>{{ $user?->full_name }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ $t['mobile'] }}</th>
                        <td dir="ltr">{{ $user?->mobile_no }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ $t['role'] }}</th>
                        <td>{{ $roleLabel }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ $t['account_status'] }}</th>
                        <td><span class="status-pill status-pill-success">{{ $t['active'] }}</span></td>
                    </tr>
                    <tr>
                        <th scope="row">{{ $t['access'] }}</th>
                        <td>{{ $t['access_value'] }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ $t['last_section'] }}</th>
                        <td>{{ $t['last_section_value'] }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
