@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $category->exists;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل تصنيف' : 'إضافة تصنيف').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل تصنيف' : 'إضافة تصنيف',
        'subtitle' => $isEdit
            ? 'حدّث بيانات التصنيف وهرميتيه وحالة تفعيله.'
            : 'أنشئ تصنيفاً جديداً وحدّد نوع المتجر وحالة التفعيل.',
        'panel_title' => 'بيانات التصنيف',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى التصنيفات',
        'name' => 'اسم التصنيف',
        'description' => 'الوصف',
        'description_hint' => 'اختياري.',
        'parent' => 'التصنيف الأب',
        'parent_none' => 'بدون تصنيف أب',
        'parent_hint' => 'لا يمكن اختيار التصنيف نفسه أو أحد التصنيفات التابعة له.',
        'type' => 'نوع المتجر',
        'status' => 'الحالة',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'type_restaurant' => 'مطعم',
        'type_grocery' => 'بقالة',
        'type_pharmacy' => 'صيدلية',
        'submit_create' => 'إنشاء التصنيف',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ التصنيف',
    ] : [
        'title' => ($isEdit ? 'Edit category' : 'Add category').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit category' : 'Add category',
        'subtitle' => $isEdit
            ? 'Update the category details, hierarchy, and activation status.'
            : 'Create a new category and set its vendor type and activation status.',
        'panel_title' => 'Category details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to categories',
        'name' => 'Category name',
        'description' => 'Description',
        'description_hint' => 'Optional.',
        'parent' => 'Parent category',
        'parent_none' => 'No parent category',
        'parent_hint' => 'The category itself and its descendants cannot be selected.',
        'type' => 'Vendor type',
        'status' => 'Status',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'type_restaurant' => 'Restaurant',
        'type_grocery' => 'Grocery',
        'type_pharmacy' => 'Pharmacy',
        'submit_create' => 'Create category',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the category',
    ];

    $typeLabel = fn (object $type): string => $t['type_'.$type->code] ?? $type->name;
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
        <a class="btn btn-sidebar" href="{{ route('dash.categories.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="category-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="category-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.categories.update', $category) : route('dash.categories.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'مشروبات' : 'Drinks' }}" name="name"
                        type="text"
                        value="{{ old('name', $category->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: مشروبات' : 'Example: Drinks' }}</small>
                    @error('name')
                        <p class="field-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="description">{{ $t['description'] }}</label>
                    <textarea
                        id="description"
                        placeholder="{{ $isAr ? 'وصف مختصر وواضح' : 'A short description' }}" name="description"
                        rows="4"
                        maxlength="5000"
                        class="input @error('description') is-invalid @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description', $category->description) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: وصف مختصر وواضح' : 'Example: A short description' }}</small>
                    <p class="page-subtitle">{{ $t['description_hint'] }}</p>
                    @error('description')
                        <p class="field-error" id="description-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="parent_id">{{ $t['parent'] }}</label>
                    <select id="parent_id" name="parent_id" class="input @error('parent_id') is-invalid @enderror">
                        <option value="">{{ $t['parent_none'] }}</option>
                        @foreach ($parentOptions as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $currentParentId) === (string) $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'اختر العنصر الأعلى في التسلسل إن وجد.' : 'Choose the parent record when applicable.' }}</small>
                    <p class="page-subtitle">{{ $t['parent_hint'] }}</p>
                    @error('parent_id')
                        <p class="field-error" id="parent_id-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="vendor_type">{{ $t['type'] }}</label>
                    <select id="vendor_type" name="vendor_type" required class="input @error('vendor_type') is-invalid @enderror">
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected((string) old('vendor_type', $currentTypeId) === (string) $type->id)>{{ $typeLabel($type) }}</option>
                        @endforeach
                    </select>
                    @error('vendor_type')
                        <p class="field-error" id="vendor_type-error">{{ $message }}</p>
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

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.categories.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
