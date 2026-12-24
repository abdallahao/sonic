@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $lookup->id !== null;
    $labels = $isAr ? [
        'user_status' => 'حالات المستخدمين',
        'vendor_types' => 'أنواع المتاجر',
        'vendor_status' => 'حالات المتاجر',
        'product_status' => 'حالات المنتجات',
        'category_status' => 'حالات التصنيفات',
        'order_status' => 'حالات الطلبات',
        'driver_types' => 'أنواع السائقين',
        'driver_status' => 'حالات السائقين',
    ] : [
        'user_status' => 'User statuses',
        'vendor_types' => 'Vendor types',
        'vendor_status' => 'Vendor statuses',
        'product_status' => 'Product statuses',
        'category_status' => 'Category statuses',
        'order_status' => 'Order statuses',
        'driver_types' => 'Driver types',
        'driver_status' => 'Driver statuses',
    ];
    $groupLabel = $labels[$labelKey] ?? $labelKey;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل عنصر' : 'إضافة عنصر').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل عنصر القائمة' : 'إضافة عنصر للقائمة',
        'subtitle' => $isEdit
            ? 'حدّث اسم عنصر القائمة. الأكواد المزروعة لا يمكن إعادة تسميتها.'
            : 'أضف عنصراً جديداً إلى القائمة المحددة.',
        'panel_title' => $groupLabel,
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى القوائم',
        'code' => 'الكود',
        'code_hint' => 'أحرف صغيرة وأرقام وشرطات فقط.',
        'code_locked' => 'هذا الكود مزروع ومحمي من إعادة التسمية.',
        'name' => 'الاسم',
        'active' => 'مفعّل',
        'submit_create' => 'إنشاء العنصر',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ العنصر',
    ] : [
        'title' => ($isEdit ? 'Edit item' : 'Add item').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit lookup item' : 'Add lookup item',
        'subtitle' => $isEdit
            ? 'Update the lookup item name. Seeded codes cannot be renamed.'
            : 'Add a new item to the selected lookup table.',
        'panel_title' => $groupLabel,
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to lookups',
        'code' => 'Code',
        'code_hint' => 'Lowercase letters, numbers, hyphens, and underscores only.',
        'code_locked' => 'This seeded code is protected from renaming.',
        'name' => 'Name',
        'active' => 'Active',
        'submit_create' => 'Create item',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the item',
    ];
    $isActive = (string) old('is_active', ($hasActive && $lookup->is_active) ? '1' : '0') === '1';
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.lookups.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="lookup-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="lookup-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.lookups.update', ['table' => $table, 'lookup' => $lookup->id]) : route('dash.lookups.store', ['table' => $table]) }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="code">{{ $t['code'] }}</label>
                    <input
                        id="code"
                        placeholder="active" name="code"
                        type="text"
                        value="{{ old('code', $lookup->code) }}"
                        required
                        maxlength="100"
                        class="input @error('code') is-invalid @enderror"
                        @if ($isSeeded) readonly @endif
                        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: active' : 'Example: active' }}</small>
                    <p class="page-subtitle">{{ $isSeeded ? $t['code_locked'] : $t['code_hint'] }}</p>
                    @error('code')
                        <p class="field-error" id="code-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'قيد التجهيز' : 'Preparing' }}" name="name"
                        type="text"
                        value="{{ old('name', $lookup->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: قيد التجهيز' : 'Example: Preparing' }}</small>
                    @error('name')
                        <p class="field-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($hasActive)
                    <div class="field">
                        <input type="hidden" name="is_active" value="0">
                        <label for="is_active">
                            <input
                                id="is_active"
                                name="is_active"
                                type="checkbox"
                                value="1"
                                @checked($isActive)
                            >
                            {{ $t['active'] }}
                        </label>
                        @error('is_active')
                            <p class="field-error" id="is_active-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.lookups.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
