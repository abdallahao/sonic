@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $item->id !== null;
    $typeLabels = $isAr ? [
        'countries' => 'الدول',
        'provinces' => 'المناطق',
        'currencies' => 'العملات',
    ] : [
        'countries' => 'Countries',
        'provinces' => 'Provinces',
        'currencies' => 'Currencies',
    ];
    $singularLabels = $isAr ? [
        'countries' => 'الدولة',
        'provinces' => 'المنطقة',
        'currencies' => 'العملة',
    ] : [
        'countries' => 'Country',
        'provinces' => 'Province',
        'currencies' => 'Currency',
    ];
    $noun = $singularLabels[$type];
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل' : 'إضافة').' '.$noun.' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => ($isEdit ? 'تعديل ' : 'إضافة ').$noun,
        'subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الإعدادات',
        'name' => 'الاسم',
        'country' => 'الدولة',
        'select_country' => 'اختر الدولة',
        'code' => 'الكود',
        'code_hint' => 'ثلاثة أحرف لاتينية كبيرة (ISO 4217).',
        'symbol' => 'الرمز',
        'submit_create' => 'إنشاء',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ السجل',
    ] : [
        'title' => ($isEdit ? 'Edit' : 'Add').' '.$noun.' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => ($isEdit ? 'Edit ' : 'Add ').$noun,
        'subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to settings',
        'name' => 'Name',
        'country' => 'Country',
        'select_country' => 'Select a country',
        'code' => 'Code',
        'code_hint' => 'Three uppercase Latin letters (ISO 4217).',
        'symbol' => 'Symbol',
        'submit_create' => 'Create',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the record',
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
        <a class="btn btn-sidebar" href="{{ route('dash.settings.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="setting-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="setting-form-panel-title">{{ $typeLabels[$type] }}</h2>
                <p>{{ $t['subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.settings.update', ['type' => $type, 'setting' => $item->id]) : route('dash.settings.store', ['type' => $type]) }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                @if ($type === 'provinces')
                    <div class="field">
                        <label for="country_id">{{ $t['country'] }}</label>
                        <select
                            id="country_id"
                            name="country_id"
                            required
                            class="input @error('country_id') is-invalid @enderror"
                            @error('country_id') aria-invalid="true" aria-describedby="country_id-error" @enderror
                        >
                            <option value="">{{ $t['select_country'] }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected((string) old('country_id', $item->country_id) === (string) $country->id)>{{ $country->name }}</option>
                            @endforeach
                        </select>
                        @error('country_id')
                            <p class="field-error" id="country_id-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                @if ($type === 'currencies')
                    <div class="field">
                        <label for="code">{{ $t['code'] }}</label>
                        <input
                            id="code"
                            placeholder="ILS" name="code"
                            type="text"
                            value="{{ old('code', $item->code) }}"
                            required
                            minlength="3"
                            maxlength="3"
                            dir="ltr"
                            class="input @error('code') is-invalid @enderror"
                            @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                        >
                    <small class="field-help">{{ $isAr ? 'مثال: ILS' : 'Example: ILS' }}</small>
                        <p class="page-subtitle">{{ $t['code_hint'] }}</p>
                        @error('code')
                            <p class="field-error" id="code-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'شيكل' : 'Shekel' }}" name="name"
                        type="text"
                        value="{{ old('name', $item->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: شيكل' : 'Example: Shekel' }}</small>
                    @error('name')
                        <p class="field-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($type === 'currencies')
                    <div class="field">
                        <label for="symbol">{{ $t['symbol'] }}</label>
                        <input
                            id="symbol"
                            placeholder="₪" name="symbol"
                            type="text"
                            value="{{ old('symbol', $item->symbol) }}"
                            required
                            maxlength="10"
                            class="input @error('symbol') is-invalid @enderror"
                            @error('symbol') aria-invalid="true" aria-describedby="symbol-error" @enderror
                        >
                    <small class="field-help">{{ $isAr ? 'مثال: ₪' : 'Example: ₪' }}</small>
                        @error('symbol')
                            <p class="field-error" id="symbol-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.settings.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
