@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $item->id !== null;
    $isSocial = $table === 'cms_social_media_links';
    $sectionKey = $isSocial ? 'social_links' : 'terms';
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل عنصر' : 'إضافة عنصر').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل عنصر المحتوى' : 'إضافة عنصر للمحتوى',
        'subtitle' => $isEdit
            ? 'حدّث بيانات العنصر ثم احفظ التعديلات.'
            : 'أضف عنصراً جديداً إلى قسم المحتوى المحدد.',
        'panel_title' => $isSocial ? 'بيانات رابط التواصل' : 'بيانات المحتوى',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى المحتوى',
        'type' => 'النوع',
        'content' => $isSocial ? 'الرابط' : 'صفحات التطبيق',
        'content_hint' => $isSocial ? 'يجب أن يبدأ الرابط بـ http:// أو https://' : 'يُعرض المحتوى كنص آمن.',
        'content_text' => 'النص البديل',
        'content_text_hint' => 'اختياري.',
        'submit_create' => 'إنشاء العنصر',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ العنصر',
        'sections' => [
            'terms' => 'الشروط والأحكام',
            'social_links' => 'روابط التواصل الاجتماعي',
        ],
    ] : [
        'title' => ($isEdit ? 'Edit item' : 'Add item').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit CMS item' : 'Add CMS item',
        'subtitle' => $isEdit
            ? 'Update the CMS item details and save the changes.'
            : 'Add a new item to the selected CMS section.',
        'panel_title' => $isSocial ? 'Social link details' : 'Content details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to CMS',
        'type' => 'Type',
        'content' => $isSocial ? 'Link' : 'Content',
        'content_hint' => $isSocial ? 'The link must start with http:// or https://.' : 'Content is displayed as escaped text.',
        'content_text' => 'Plain-text content',
        'content_text_hint' => 'Optional.',
        'submit_create' => 'Create item',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the item',
        'sections' => [
            'terms' => 'Terms and conditions',
            'social_links' => 'Social media links',
        ],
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
        <a class="btn btn-sidebar" href="{{ route('dash.cms.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-error" role="alert" aria-live="assertive">
            <strong>{{ $t['error_title'] }}</strong>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel" aria-labelledby="cms-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="cms-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['sections'][$sectionKey] }} — {{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.cms.update', ['table' => $table, 'id' => $item->id]) : route('dash.cms.store', ['table' => $table]) }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="type">{{ $t['type'] }}</label>
                    <input
                        id="type"
                        placeholder="privacy" name="type"
                        type="text"
                        value="{{ old('type', $item->type) }}"
                        required
                        maxlength="255"
                        class="input @error('type') is-invalid @enderror"
                        @error('type') aria-invalid="true" aria-describedby="type-error" @enderror
                    >
                    @error('type')
                        <p class="field-error" id="type-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="content">{{ $t['content'] }}</label>
                    @if ($isSocial)
                        <input
                            id="content"
                            name="content"
                            type="url"
                            value="{{ old('content', $item->content) }}"
                            required
                            maxlength="255"
                            placeholder="https://"
                            dir="ltr"
                            class="input @error('content') is-invalid @enderror"
                            @error('content') aria-invalid="true" aria-describedby="content-error" @enderror
                        >
                    <small class="field-help">{{ $isAr ? 'مثال: https://example.com/privacy' : 'Example: https://example.com/privacy' }}</small>
                    @else
                        <textarea
                            id="content"
                            placeholder="https://example.com/privacy" name="content"
                            rows="10"
                            required
                            maxlength="65000"
                            class="input @error('content') is-invalid @enderror"
                            @error('content') aria-invalid="true" aria-describedby="content-error" @enderror
                        >{{ old('content', $item->content) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: https://example.com/privacy' : 'Example: https://example.com/privacy' }}</small>
                    @endif
                    <p class="page-subtitle">{{ $t['content_hint'] }}</p>
                    @error('content')
                        <p class="field-error" id="content-error">{{ $message }}</p>
                    @enderror
                </div>

                @if (! $isSocial)
                    <div class="field">
                        <label for="content_text">{{ $t['content_text'] }}</label>
                        <textarea
                            id="content_text"
                            placeholder="{{ $isAr ? 'شروط الاستخدام' : 'Terms of use' }}" name="content_text"
                            rows="4"
                            maxlength="65000"
                            class="input @error('content_text') is-invalid @enderror"
                            @error('content_text') aria-invalid="true" aria-describedby="content_text-error" @enderror
                        >{{ old('content_text', $item->content_text) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: شروط الاستخدام' : 'Example: Terms of use' }}</small>
                        <p class="page-subtitle">{{ $t['content_text_hint'] }}</p>
                        @error('content_text')
                            <p class="field-error" id="content_text-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.cms.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
