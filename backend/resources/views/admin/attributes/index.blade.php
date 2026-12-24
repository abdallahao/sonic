@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'خصائص المنتجات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'خصائص المنتجات',
        'subtitle' => 'إدارة أنواع الخصائص وقيمها وتصنيفاتها.',
        'create' => 'إضافة خاصية',
        'panel_title' => 'قائمة الخصائص',
        'panel_subtitle' => 'تظهر القيم والتصنيفات المرتبطة بكل خاصية.',
        'caption' => 'خصائص المنتجات المسجلة',
        'name' => 'اسم الخاصية',
        'values' => 'القيم',
        'categories' => 'التصنيفات',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذه الخاصية وقيمها وارتباطاتها؟',
        'none' => '—',
        'empty' => 'لا توجد خصائص حتى الآن.',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Product attributes | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Product attributes',
        'subtitle' => 'Manage attribute types, their values, and category assignments.',
        'create' => 'Add attribute',
        'panel_title' => 'Attributes list',
        'panel_subtitle' => 'Values and assigned categories are shown for each attribute.',
        'caption' => 'Registered product attributes',
        'name' => 'Attribute name',
        'values' => 'Values',
        'categories' => 'Categories',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this attribute with its values and assignments?',
        'none' => '—',
        'empty' => 'No attributes yet.',
        'error_title' => 'Could not complete the action',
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
        <a class="btn btn-primary" href="{{ route('dash.attributes.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="attributes-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="attributes-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['values'] }}</th>
                        <th scope="col">{{ $t['categories'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($types as $type)
                        @php
                            $typeValues = $values->get($type->id, collect());
                            $typeCategories = $assignments->get($type->id, collect());
                        @endphp
                        <tr>
                            <th scope="row">{{ $type->name }}</th>
                            <td>
                                @if ($typeValues->isEmpty())
                                    {{ $t['none'] }}
                                @else
                                    {{ $typeValues->pluck('name')->implode(', ') }}
                                @endif
                            </td>
                            <td>
                                @if ($typeCategories->isEmpty())
                                    {{ $t['none'] }}
                                @else
                                    {{ $typeCategories->pluck('name')->implode(', ') }}
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.attributes.edit', ['attribute' => $type->id]) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.attributes.destroy', ['attribute' => $type->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
