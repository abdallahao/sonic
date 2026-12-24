@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $user->exists;
    $isSelf = $isEdit && auth()->id() === $user->id;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل مستخدم' : 'إضافة مستخدم').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل مستخدم' : 'إضافة مستخدم',
        'subtitle' => $isEdit
            ? 'حدّث بيانات المستخدم ودوره وحالته. اترك كلمة المرور فارغة للإبقاء عليها.'
            : 'أنشئ حساباً جديداً بدور على حارس الويب وحالة محددة.',
        'panel_title' => 'بيانات المستخدم',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى المستخدمين',
        'full_name' => 'الاسم الكامل',
        'mobile' => 'رقم الجوال',
        'mobile_hint' => 'مثال: 05XXXXXXXX',
        'email' => 'البريد الإلكتروني',
        'email_hint' => 'اختياري',
        'role' => 'الدور',
        'status' => 'الحالة',
        'password' => 'كلمة المرور',
        'password_optional' => 'كلمة المرور الجديدة (اختياري)',
        'confirm_password' => 'تأكيد كلمة المرور',
        'password_hint' => '8 أحرف على الأقل. لا تُعرض كلمات المرور المحفوظة.',
        'submit_create' => 'إنشاء المستخدم',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ المستخدم',
        'self_role_note' => 'لا يمكنك تغيير دور حسابك الحالي.',
        'role_admin' => 'مدير',
        'role_vendor' => 'تاجر',
        'role_user' => 'مستخدم',
        'role_driver' => 'سائق',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_suspended' => 'موقوف',
    ] : [
        'title' => ($isEdit ? 'Edit user' : 'Add user').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit user' : 'Add user',
        'subtitle' => $isEdit
            ? 'Update the user details, role, and status. Leave password blank to keep the current one.'
            : 'Create a new account with a web-guard role and a status.',
        'panel_title' => 'User details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to users',
        'full_name' => 'Full name',
        'mobile' => 'Mobile number',
        'mobile_hint' => 'Example: 05XXXXXXXX',
        'email' => 'Email',
        'email_hint' => 'Optional',
        'role' => 'Role',
        'status' => 'Status',
        'password' => 'Password',
        'password_optional' => 'New password (optional)',
        'confirm_password' => 'Confirm password',
        'password_hint' => 'At least 8 characters. Stored passwords are never shown.',
        'submit_create' => 'Create user',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the user',
        'self_role_note' => 'You cannot change the role of your own account.',
        'role_admin' => 'Admin',
        'role_vendor' => 'Vendor',
        'role_user' => 'User',
        'role_driver' => 'Driver',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_suspended' => 'Suspended',
    ];

    $roleLabel = fn (string $role): string => match ($role) {
        'Admin' => $t['role_admin'],
        'Vendor' => $t['role_vendor'],'VendorStaff'=>$isAr?'مدخل بيانات':'Data entry',
        'User' => $t['role_user'],
        'Driver' => $t['role_driver'],
        default => $role,
    };
    $statusLabel = fn (object $status): string => $t['status_'.$status->code] ?? $status->name;
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.users.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="user-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="user-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.users.update', $user) : route('dash.users.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="full_name">{{ $t['full_name'] }}</label>
                    <input
                        id="full_name"
                        placeholder="{{ $isAr ? 'سامي أحمد' : 'Sam Ahmad' }}" name="full_name"
                        type="text"
                        value="{{ old('full_name', $user->full_name) }}"
                        required
                        maxlength="255"
                        autocomplete="name"
                        class="input @error('full_name') is-invalid @enderror"
                        @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: سامي أحمد' : 'Example: Sam Ahmad' }}</small>
                    @error('full_name')
                        <p class="field-error" id="full_name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="mobile_no">{{ $t['mobile'] }}</label>
                    <input
                        id="mobile_no"
                        name="mobile_no"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        value="{{ old('mobile_no', $user->mobile_no) }}"
                        placeholder="{{ $t['mobile_hint'] }}"
                        required
                        maxlength="20"
                        autocomplete="username"
                        class="input @error('mobile_no') is-invalid @enderror"
                        @error('mobile_no') aria-invalid="true" aria-describedby="mobile_no-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: 0591234567' : 'Example: 0591234567' }}</small>
                    @error('mobile_no')
                        <p class="field-error" id="mobile_no-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="email">{{ $t['email'] }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        dir="ltr"
                        value="{{ old('email', $user->email) }}"
                        placeholder="{{ $t['email_hint'] }}"
                        maxlength="255"
                        autocomplete="email"
                        class="input @error('email') is-invalid @enderror"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p class="field-error" id="email-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    @if ($isSelf)
                        <label>{{ $t['role'] }}</label>
                        <input type="hidden" name="role" value="Admin">
                        <p class="page-subtitle">{{ $t['self_role_note'] }}</p>
                    @else
                        <label for="role">{{ $t['role'] }}</label>
                        <select id="role" name="role" required class="input <label for="staff_vendor_id">{{ $isAr?'المتجر لمدخل البيانات فقط':'Store for data entry staff only' }}</label>
<select class="input" id="staff_vendor_id" name="staff_vendor_id"><option value="">—</option>
@foreach($staffShops as $shop)<option value="{{ $shop->id }}" @selected(old('staff_vendor_id',$user->staff_vendor_id)==$shop->id)>{{ $shop->company_name }}</option>@endforeach</select>
@error('role') is-invalid @enderror">
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected(old('role', $currentRole) === $role)>{{ $roleLabel($role) }}</option>
                            @endforeach
                        </select>
                    <small class="field-help">{{ $isAr ? 'يحدد دور الحساب الصفحات المتاحة له.' : 'The role determines accessible pages.' }}</small>
                    @endif
                    <label for="staff_vendor_id">{{ $isAr?'المتجر لمدخل البيانات فقط':'Store for data entry staff only' }}</label>
<select class="input" id="staff_vendor_id" name="staff_vendor_id"><option value="">—</option>
@foreach($staffShops as $shop)<option value="{{ $shop->id }}" @selected(old('staff_vendor_id',$user->staff_vendor_id)==$shop->id)>{{ $shop->company_name }}</option>@endforeach</select>
@error('role')
                        <p class="field-error" id="role-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="status_id">{{ $t['status'] }}</label>
                    <select id="status_id" name="status_id" required class="input @error('status_id') is-invalid @enderror">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected((string) old('status_id', $currentStatusId) === (string) $status->id)>{{ $statusLabel($status) }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'حدد حالة السجل عند الحفظ.' : 'Select its status after saving.' }}</small>
                    @error('status_id')
                        <p class="field-error" id="status_id-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">{{ $isEdit ? $t['password_optional'] : $t['password'] }}</label>
                    <input
                        id="password"
                        placeholder="••••••••" name="password"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        @if (! $isEdit) required @endif
                        class="input @error('password') is-invalid @enderror"
                        @error('password') aria-invalid="true" aria-describedby="password-hint password-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'استخدم كلمة مرور فريدة ولا تشاركها.' : 'Use a unique password and keep it private.' }}</small>
                    <p class="page-subtitle" id="password-hint">{{ $t['password_hint'] }}</p>
                    @error('password')
                        <p class="field-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">{{ $t['confirm_password'] }}</label>
                    <input
                        id="password_confirmation"
                        placeholder="••••••••" name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        @if (! $isEdit) required @endif
                        class="input"
                    >
                    <small class="field-help">{{ $isAr ? 'أعد إدخال كلمة المرور نفسها.' : 'Repeat the same password.' }}</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.users.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
