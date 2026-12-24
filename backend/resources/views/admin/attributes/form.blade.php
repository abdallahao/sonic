@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $attribute->id !== null;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل خاصية' : 'إضافة خاصية').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل خاصية' : 'إضافة خاصية',
        'subtitle' => $isEdit
            ? 'حدّث اسم الخاصية وقيمها وتصنيفاتها.'
            : 'أنشئ خاصية جديدة وحدّد التصنيفات المرتبطة بها.',
        'panel_title' => 'بيانات الخاصية',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الخصائص',
        'name' => 'اسم الخاصية',
        'categories' => 'التصنيفات المرتبطة',
        'categories_none' => 'لا توجد تصنيفات متاحة.',
        'values_title' => 'قيم الخاصية',
        'values_subtitle' => 'أضف القيم أو عدّلها أو احذف غير المستخدمة منها.',
        'value_name' => 'اسم القيمة',
        'actions' => 'الإجراءات',
        'add_value' => 'إضافة قيمة',
        'save_value' => 'حفظ',
        'delete_value' => 'حذف',
        'delete_value_confirm' => 'هل تريد حذف هذه القيمة؟',
        'values_empty' => 'لا توجد قيم لهذه الخاصية بعد.',
        'submit_create' => 'إنشاء الخاصية',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ البيانات',
    ] : [
        'title' => ($isEdit ? 'Edit attribute' : 'Add attribute').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit attribute' : 'Add attribute',
        'subtitle' => $isEdit
            ? 'Update the attribute name, values, and category assignments.'
            : 'Create a new attribute and choose its category assignments.',
        'panel_title' => 'Attribute details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to attributes',
        'name' => 'Attribute name',
        'categories' => 'Assigned categories',
        'categories_none' => 'No categories available.',
        'values_title' => 'Attribute values',
        'values_subtitle' => 'Add, rename, or remove unused values.',
        'value_name' => 'Value name',
        'actions' => 'Actions',
        'add_value' => 'Add value',
        'save_value' => 'Save',
        'delete_value' => 'Delete',
        'delete_value_confirm' => 'Delete this value?',
        'values_empty' => 'No values for this attribute yet.',
        'submit_create' => 'Create attribute',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the data',
    ];
    $selectedCategories = array_map('intval', (array) old('categories', $assignedCategoryIds));
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.attributes.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="attribute-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="attribute-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.attributes.update', ['attribute' => $attribute->id]) : route('dash.attributes.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'المقاس' : 'Size' }}" name="name"
                        type="text"
                        value="{{ old('name', $attribute->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: المقاس' : 'Example: Size' }}</small>
                    @error('name')
                        <p class="field-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <div class="checkbox-group-head">
                        <span>{{ $t['categories'] }}</span>
                        @if ($categories->isNotEmpty())
                            <div class="checkbox-group-tools">
                                <span class="field-help" data-select-count="categories">{{ count($selectedCategories) }} / {{ $categories->count() }}</span>
                                <label class="checkbox-select-all">
                                    <input type="checkbox" data-select-all="categories">
                                    <span>{{ $isAr ? 'تحديد الكل' : 'Select all' }}</span>
                                </label>
                            </div>
                        @endif
                    </div>
                    @if ($categories->isEmpty())
                        <p class="page-subtitle">{{ $t['categories_none'] }}</p>
                    @else
                        <div class="checkbox-grid">
                            @foreach ($categories as $category)
                                <label class="checkbox-card">
                                    <input
                                        type="checkbox"
                                        name="categories[]"
                                        value="{{ $category->id }}"
                                        data-select-group="categories"
                                        @checked(in_array((int) $category->id, $selectedCategories, true))
                                    >
                                    <span>{{ $category->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('categories')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                    @error('categories.*')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.attributes.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>

            @if ($isEdit)
                <hr style="margin: 24px 0; border: 0; border-block-start: 1px solid var(--border);">

                <header class="panel-head" style="padding: 0 0 16px;">
                    <div>
                        <h2>{{ $t['values_title'] }}</h2>
                        <p>{{ $t['values_subtitle'] }}</p>
                    </div>
                </header>

                @if ($values->isEmpty())
                    <p class="page-subtitle">{{ $t['values_empty'] }}</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <caption>{{ $t['values_title'] }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ $t['value_name'] }}</th>
                                    <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($values as $value)
                                    <tr>
                                        <td>
                                            <form method="POST" action="{{ route('dash.attributes.values.update', ['attribute' => $attribute->id, 'value' => $value->id]) }}" class="row-actions">
                                                @csrf
                                                @method('PUT')
                                                <label class="visually-hidden" for="value-{{ $value->id }}">{{ $t['value_name'] }}</label>
                                                <input
                                                    id="value-{{ $value->id }}"
                                                    placeholder="{{ $isAr ? 'المقاس' : 'Size' }}" name="name"
                                                    type="text"
                                                    value="{{ old('name', $value->name) }}"
                                                    required
                                                    maxlength="255"
                                                    class="input"
                                                >
                    <small class="field-help">{{ $isAr ? 'مثال: المقاس' : 'Example: Size' }}</small>
                                                <button type="submit" class="btn btn-sidebar">{{ $t['save_value'] }}</button>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('dash.attributes.values.destroy', ['attribute' => $attribute->id, 'value' => $value->id]) }}" data-confirm="{{ $t['delete_value_confirm'] }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sidebar">{{ $t['delete_value'] }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <form class="form-stack" method="POST" action="{{ route('dash.attributes.values.store', ['attribute' => $attribute->id]) }}" style="margin-block-start: 16px;">
                    @csrf
                    <div class="field">
                        <label for="new_value_name">{{ $t['value_name'] }}</label>
                        <input
                            id="new_value_name"
                            placeholder="{{ $isAr ? 'المقاس' : 'Size' }}" name="name"
                            type="text"
                            required
                            maxlength="255"
                            class="input @error('name') is-invalid @enderror"
                        >
                    <small class="field-help">{{ $isAr ? 'مثال: المقاس' : 'Example: Size' }}</small>
                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">{{ $t['add_value'] }}</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
