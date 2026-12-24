@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $role->exists;
    $isBuiltin = $isEdit && in_array($role->name, $builtinRoles, true);
    $isAdmin = $role->name === 'Admin';
    $selected = old('permissions', $currentPermissions);
    $selected = is_array($selected) ? $selected : [];
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل دور' : 'إضافة دور').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل دور' : 'إضافة دور',
        'subtitle' => $isEdit
            ? 'حدّث اسم الدور وصلاحياته. الأدوار المدمجة محمية ولا يمكن إعادة تسميتها.'
            : 'أنشئ دوراً جديداً على حارس الويب واختر صلاحياته.',
        'panel_title' => 'بيانات الدور',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الأدوار',
        'name' => 'اسم الدور',
        'name_hint' => 'مثال: Support',
        'name_locked' => 'الدور المدمج محمي ولا يمكن إعادة تسميته.',
        'permissions' => 'الصلاحيات',
        'permissions_hint' => 'اختر الصلاحيات الممنوحة لهذا الدور.',
        'permissions_none' => 'لا توجد صلاحيات متاحة.',
        'admin_only' => 'محصورة بدور المدير',
        'submit_create' => 'إنشاء الدور',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الدور',
    ] : [
        'title' => ($isEdit ? 'Edit role' : 'Add role').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit role' : 'Add role',
        'subtitle' => $isEdit
            ? 'Update the role name and permissions. Built-in roles are protected and cannot be renamed.'
            : 'Create a new web-guard role and choose its permissions.',
        'panel_title' => 'Role details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to roles',
        'name' => 'Role name',
        'name_hint' => 'Example: Support',
        'name_locked' => 'This built-in role is protected and cannot be renamed.',
        'permissions' => 'Permissions',
        'permissions_hint' => 'Select the permissions granted to this role.',
        'permissions_none' => 'No permissions available.',
        'admin_only' => 'Reserved for the Admin role',
        'submit_create' => 'Create role',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the role',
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
        <a class="btn btn-sidebar" href="{{ route('dash.roles.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="role-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="role-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.roles.update', $role) : route('dash.roles.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    @if ($isBuiltin)
                        <input type="hidden" name="name" value="{{ $role->name }}">
                        <input
                            id="name"
                            type="text"
                            value="{{ $role->name }}"
                            readonly
                            class="input"
                            aria-describedby="name-hint"
                        >
                        <p class="page-subtitle" id="name-hint">{{ $t['name_locked'] }}</p>
                    @else
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $role->name) }}"
                            placeholder="{{ $t['name_hint'] }}"
                            required
                            maxlength="255"
                            class="input @error('name') is-invalid @enderror"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        >
                    <small class="field-help">{{ $isAr ? 'مثال: CatalogEditor' : 'Example: CatalogEditor' }}</small>
                        @error('name')
                            <p class="field-error" id="name-error">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <fieldset class="field">
                    <legend>{{ $t['permissions'] }}</legend>
                    <p class="page-subtitle">{{ $t['permissions_hint'] }}</p>
                    @if ($permissions->isEmpty())
                        <p>{{ $t['permissions_none'] }}</p>
                    @else
                        @foreach ($permissions as $permission)
                            @php
                                $isAdminPermission = $permission->name === 'admin.access';
                                $isLocked = $isAdminPermission;
                                $isChecked = $isAdmin ? true : in_array($permission->name, $selected, true);
                            @endphp
                            <div class="row-actions">
                                @if ($isLocked && $isChecked)
                                    <input type="hidden" name="permissions[]" value="{{ $permission->name }}">
                                @endif
                                <input
                                    id="permission-{{ $permission->id }}"
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->name }}"
                                    @checked($isChecked)
                                    @disabled($isLocked)
                                >
                                <label for="permission-{{ $permission->id }}">
                                    {{ $permission->label ?? $permission->name }} @include('admin.permissions.description')
                                    <span dir="ltr">({{ $permission->name }})</span>
                                    @if ($isAdminPermission)
                                        — {{ $t['admin_only'] }}
                                    @endif
                                </label>
                            </div>
                        @endforeach
                    @endif
                    @error('permissions')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.roles.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
