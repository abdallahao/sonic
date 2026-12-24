@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الإعدادات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الإعدادات الأساسية',
        'subtitle' => 'إدارة الدول والمناطق والعملات مع حماية السجلات المرتبطة.',
        'add' => 'إضافة',
        'name' => 'الاسم',
        'country' => 'الدولة',
        'code' => 'الكود',
        'symbol' => 'الرمز',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا السجل؟',
        'empty_countries' => 'لا توجد دول.',
        'empty_provinces' => 'لا توجد مناطق.',
        'empty_currencies' => 'لا توجد عملات.',
        'protected' => 'محمي',
        'countries' => 'الدول',
        'provinces' => 'المناطق',
        'currencies' => 'العملات',
        'panel_countries' => 'إدارة الدول',
        'panel_provinces' => 'إدارة المناطق',
        'panel_currencies' => 'إدارة العملات',
        'panel_note' => 'لا يمكن حذف أي سجل مرتبط ببيانات أخرى.',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Settings | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Core settings',
        'subtitle' => 'Manage countries, provinces, and currencies with reference protection.',
        'add' => 'Add',
        'name' => 'Name',
        'country' => 'Country',
        'code' => 'Code',
        'symbol' => 'Symbol',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this record?',
        'empty_countries' => 'No countries.',
        'empty_provinces' => 'No provinces.',
        'empty_currencies' => 'No currencies.',
        'protected' => 'Protected',
        'countries' => 'Countries',
        'provinces' => 'Provinces',
        'currencies' => 'Currencies',
        'panel_countries' => 'Countries',
        'panel_provinces' => 'Provinces',
        'panel_currencies' => 'Currencies',
        'panel_note' => 'Records referenced by other data cannot be deleted.',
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

    <section class="panel" aria-labelledby="settings-countries-title">
        <header class="panel-head">
            <div>
                <h2 id="settings-countries-title">{{ $t['panel_countries'] }}</h2>
                <p>{{ $t['panel_note'] }}</p>
            </div>
            <a class="btn btn-primary" href="{{ route('dash.settings.create', ['type' => 'countries']) }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['add'] }}</a>
        </header>
        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['countries'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($countries as $country)
                        <tr>
                            <td>{{ $country->name }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.settings.edit', ['type' => 'countries', 'setting' => $country->id]) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.settings.destroy', ['type' => 'countries', 'setting' => $country->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">{{ $t['empty_countries'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="settings-provinces-title">
        <header class="panel-head">
            <div>
                <h2 id="settings-provinces-title">{{ $t['panel_provinces'] }}</h2>
                <p>{{ $t['panel_note'] }}</p>
            </div>
            <a class="btn btn-primary" href="{{ route('dash.settings.create', ['type' => 'provinces']) }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['add'] }}</a>
        </header>
        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['provinces'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['country'] }}</th>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($provinces as $province)
                        <tr>
                            <td>{{ $province->country_name ?? '—' }}</td>
                            <td>{{ $province->name }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.settings.edit', ['type' => 'provinces', 'setting' => $province->id]) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.settings.destroy', ['type' => 'provinces', 'setting' => $province->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">{{ $t['empty_provinces'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="settings-currencies-title">
        <header class="panel-head">
            <div>
                <h2 id="settings-currencies-title">{{ $t['panel_currencies'] }}</h2>
                <p>{{ $t['panel_note'] }}</p>
            </div>
            <a class="btn btn-primary" href="{{ route('dash.settings.create', ['type' => 'currencies']) }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['add'] }}</a>
        </header>
        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['currencies'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['code'] }}</th>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['symbol'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($currencies as $currency)
                        @php
                            $isProtected = in_array($currency->code, $seededCurrencyCodes, true);
                        @endphp
                        <tr>
                            <th scope="row" dir="ltr">
                                {{ $currency->code }}
                                @if ($isProtected)
                                    <span class="badge">{{ $t['protected'] }}</span>
                                @endif
                            </th>
                            <td>{{ $currency->name }}</td>
                            <td>{{ $currency->symbol }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.settings.edit', ['type' => 'currencies', 'setting' => $currency->id]) }}">{{ $t['edit'] }}</a>
                                    @if (! $isProtected)
                                        <form method="POST" action="{{ route('dash.settings.destroy', ['type' => 'currencies', 'setting' => $currency->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ $t['empty_currencies'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
