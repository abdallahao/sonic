@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'التصنيفات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'التصنيفات',
        'subtitle' => 'إدارة التصنيفات وهرميتها وأنواع المتاجر وحالة التفعيل.',
        'create' => 'إضافة تصنيف',
        'panel_title' => 'قائمة التصنيفات',
        'panel_subtitle' => 'يمكن ترتيب التصنيفات في هرمية حسب التصنيف الأب.',
        'caption' => 'التصنيفات المسجلة',
        'name' => 'اسم التصنيف',
        'parent' => 'التصنيف الأب',
        'type' => 'النوع',
        'status' => 'الحالة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا التصنيف؟',
        'empty' => 'لا توجد تصنيفات حتى الآن.',
        'none' => '—',
        'type_restaurant' => 'مطعم',
        'type_grocery' => 'بقالة',
        'type_pharmacy' => 'صيدلية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Categories | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Categories',
        'subtitle' => 'Manage categories, their hierarchy, vendor types, and activation status.',
        'create' => 'Add category',
        'panel_title' => 'Categories list',
        'panel_subtitle' => 'Categories can be nested using a parent category.',
        'caption' => 'Registered categories',
        'name' => 'Category name',
        'parent' => 'Parent category',
        'type' => 'Type',
        'status' => 'Status',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this category?',
        'empty' => 'No categories yet.',
        'none' => '—',
        'type_restaurant' => 'Restaurant',
        'type_grocery' => 'Grocery',
        'type_pharmacy' => 'Pharmacy',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'error_title' => 'Could not complete the action',
    ];

    $typeLabel = fn (?object $type): string => $type === null
        ? $t['none']
        : ($t['type_'.$type->code] ?? $type->name);
    $statusLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['status_'.$status->code] ?? $status->name);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn" href="{{ route('dash.storeCategories') }}">{{ app()->getLocale()==='ar'?'تصنيفات المتاجر وExcel':'Store categories and Excel' }}</a>
 <a class="btn btn-primary" href="{{ route('dash.categories.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="categories-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="categories-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$categories,'filters'=>['status'=>'pm_categories_status','type'=>'vn_types_of_vendors']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['parent'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        @php
                            $type = $types->firstWhere('id', $category->vendor_type);
                            $status = $statuses->firstWhere('id', $category->status_id);
                        @endphp
                        <tr>
                            <th scope="row">{{ $category->name }}</th>
                            <td>{{ $category->parent?->name ?? $t['none'] }}</td>
                            <td>{{ $typeLabel($type) }}</td>
                            <td><span class="status-pill">{{ $statusLabel($status) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.categories.edit', $category) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.categories.destroy', $category) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$categories])

    </section>
@endsection
