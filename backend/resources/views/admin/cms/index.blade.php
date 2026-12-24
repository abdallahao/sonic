@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'المحتوى | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'صفحات التطبيق',
        'subtitle' => 'إدارة المحتوى الخاص بالشروط والأحكام وروابط التواصل الاجتماعي.',
        'panel_subtitle' => 'يمكن إضافة عناصر جديدة وتعديلها أو حذفها.',
        'add' => 'إضافة عنصر',
        'type' => 'النوع',
        'content' => 'صفحات التطبيق',
        'link' => 'الرابط',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا العنصر؟',
        'empty' => 'لا توجد عناصر حتى الآن.',
        'error_title' => 'تعذر تنفيذ العملية',
        'sections' => [
            'terms' => 'الشروط والأحكام',
            'social_links' => 'روابط التواصل الاجتماعي',
        ],
    ] : [
        'title' => 'CMS | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'CMS',
        'subtitle' => 'Content management for terms and social media links.',
        'panel_subtitle' => 'Add, edit, or delete CMS items.',
        'add' => 'Add item',
        'type' => 'Type',
        'content' => 'Content',
        'link' => 'Link',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this CMS item?',
        'empty' => 'No items yet.',
        'error_title' => 'Could not complete the action',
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

    @foreach ($sections as $section)
        @php
            $label = $t['sections'][$section['key']] ?? $section['key'];
            $isSocial = $section['key'] === 'social_links';
        @endphp
        <section class="panel" aria-labelledby="{{ $section['key'] }}-panel-title">
            <header class="panel-head">
                <div>
                    <h2 id="{{ $section['key'] }}-panel-title">{{ $label }}</h2>
                    <p>{{ $t['panel_subtitle'] }}</p>
                </div>
                <a class="btn btn-primary" href="{{ route('dash.cms.create', ['table' => $section['table']]) }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['add'] }}</a>
            </header>

            <div class="table-wrap">
                <table class="data-table">
                    <caption>{{ $label }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ $t['type'] }}</th>
                            <th scope="col">{{ $isSocial ? $t['link'] : $t['content'] }}</th>
                            <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($section['rows'] as $row)
                            @php
                                $safeLink = $isSocial && preg_match('#^https?://#i', $row->content) === 1;
                            @endphp
                            <tr>
                                <th scope="row" dir="ltr">{{ $row->type }}</th>
                                <td>
                                    @if ($isSocial)
                                        @if ($safeLink)
                                            <a href="{{ $row->content }}" target="_blank" rel="noopener noreferrer" dir="ltr">{{ $row->content }}</a>
                                        @else
                                            <span dir="ltr">{{ $row->content }}</span>
                                        @endif
                                    @else
                                        <pre style="white-space: pre-wrap; margin: 0;">{{ $row->content }}</pre>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sidebar" href="{{ route('dash.cms.edit', ['table' => $section['table'], 'id' => $row->id]) }}">{{ $t['edit'] }}</a>
                                        <form method="POST" action="{{ route('dash.cms.destroy', ['table' => $section['table'], 'id' => $row->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">{{ $t['empty'] }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
@endsection
