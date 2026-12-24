@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'القوائم المرجعية | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'القوائم المرجعية',
        'subtitle' => 'إدارة حالات وأنواع المستخدمين والمتاجر والمنتجات والتصنيفات والطلبات والسائقين.',
        'panel_title' => 'جداول القوائم',
        'panel_subtitle' => 'الأكواد المزروعة محمية من إعادة التسمية أو الحذف.',
        'add' => 'إضافة عنصر',
        'code' => 'الكود',
        'name' => 'الاسم',
        'active' => 'مفعّل',
        'active_yes' => 'نعم',
        'active_no' => 'لا',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف عنصر القائمة؟',
        'empty' => 'لا توجد عناصر في هذه القائمة.',
        'protected' => 'محمي',
        'error_title' => 'تعذر تنفيذ العملية',
        'nothing' => 'لا توجد عناصر.',
        'groups' => [
            'user_status' => 'حالات المستخدمين',
            'vendor_types' => 'أنواع المتاجر',
            'vendor_status' => 'حالات المتاجر',
            'product_status' => 'حالات المنتجات',
            'category_status' => 'حالات التصنيفات',
            'order_status' => 'حالات الطلبات',
            'driver_types' => 'أنواع السائقين',
            'driver_status' => 'حالات السائقين',
        ],
    ] : [
        'title' => 'Lookups | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Lookups',
        'subtitle' => 'Manage statuses and types for users, vendors, products, categories, orders, and drivers.',
        'panel_title' => 'Lookup tables',
        'panel_subtitle' => 'Seeded codes are protected from renaming and deletion.',
        'add' => 'Add item',
        'code' => 'Code',
        'name' => 'Name',
        'active' => 'Active',
        'active_yes' => 'Yes',
        'active_no' => 'No',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this lookup item?',
        'empty' => 'No items in this lookup table.',
        'protected' => 'Protected',
        'error_title' => 'Could not complete the action',
        'nothing' => 'No items.',
        'groups' => [
            'user_status' => 'User statuses',
            'vendor_types' => 'Vendor types',
            'vendor_status' => 'Vendor statuses',
            'product_status' => 'Product statuses',
            'category_status' => 'Category statuses',
            'order_status' => 'Order statuses',
            'driver_types' => 'Driver types',
            'driver_status' => 'Driver statuses',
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

    <nav class="lookup-jump" aria-label="{{ $t['panel_title'] }}">
        @foreach ($groups as $group)
            <a href="#{{ $group['table'] }}-panel-title">{{ $t['groups'][$group['label_key']] ?? $group['label_key'] }}</a>
        @endforeach
    </nav>
    @forelse ($groups as $group)
        @php
            $label = $t['groups'][$group['label_key']] ?? $group['label_key'];
            $table = $group['table'];
            $columnCount = $group['has_active'] ? 5 : 4;
        @endphp
        <section class="panel" aria-labelledby="{{ $table }}-panel-title">
            <header class="panel-head">
                <div>
                    <h2 id="{{ $table }}-panel-title">{{ $label }}</h2>
                    <p>{{ $t['panel_subtitle'] }}</p>
                </div>
                <a class="btn btn-primary" href="{{ route('dash.lookups.create', ['table' => $table]) }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['add'] }}</a>
            </header>

            <div class="table-wrap">
                <table class="data-table">
                    <caption>{{ $label }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ $t['code'] }}</th>
                            <th scope="col">{{ $t['name'] }}</th>
                            @if ($group['has_active'])
                                <th scope="col">{{ $t['active'] }}</th>
                            @endif
                            <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($group['rows'] as $row)
                            @php
                                $isSeeded = in_array($row->code, $group['seeded'], true);
                            @endphp
                            <tr>
                                <th scope="row" dir="ltr">
                                    {{ $row->code }}
                                    @if ($isSeeded)
                                        <span class="badge">{{ $t['protected'] }}</span>
                                    @endif
                                </th>
                                <td>{{ $row->name }}</td>
                                @if ($group['has_active'])
                                    <td>{{ $row->is_active ? $t['active_yes'] : $t['active_no'] }}</td>
                                @endif
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sidebar" href="{{ route('dash.lookups.edit', ['table' => $table, 'lookup' => $row->id]) }}">{{ $t['edit'] }}</a>
                                        @if (! $isSeeded)
                                            <form method="POST" action="{{ route('dash.lookups.destroy', ['table' => $table, 'lookup' => $row->id]) }}" data-confirm="{{ $t['delete_confirm'] }}">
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
                                <td colspan="{{ $columnCount }}">{{ $t['empty'] }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <p class="page-subtitle">{{ $t['nothing'] }}</p>
    @endforelse
@endsection
