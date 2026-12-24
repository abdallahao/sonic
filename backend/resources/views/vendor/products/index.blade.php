@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'المنتجات | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => 'المنتجات',
        'subtitle' => $isAdmin
            ? 'إدارة جميع المنتجات وربطها بالمتاجر والتصنيفات والعملات.'
            : 'إدارة منتجات متجرك. أي تعديل يرسل المنتج للمراجعة من الإدارة.',
        'create' => 'إضافة منتج',
        'panel_title' => 'قائمة المنتجات',
        'panel_subtitle' => $isAdmin
            ? 'كل المنتجات في المنصة مرتبطة بمتجر وتصنيف وعملة.'
            : 'تظهر هنا منتجات متجرك فقط.',
        'caption' => 'المنتجات المسجلة',
        'code' => 'الرمز',
        'name' => 'الاسم',
        'category' => 'التصنيف',
        'vendor' => 'المتجر',
        'currency' => 'العملة',
        'status' => 'الحالة',
        'approval' => 'الموافقة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا المنتج؟',
        'empty' => 'لا توجد منتجات حتى الآن.',
        'none' => '—',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Products | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => 'Products',
        'subtitle' => $isAdmin
            ? 'Manage all products and link them to vendors, categories, and currencies.'
            : 'Manage your vendor products. Any write is sent for admin review.',
        'create' => 'Add product',
        'panel_title' => 'Products list',
        'panel_subtitle' => $isAdmin
            ? 'Every product on the platform is linked to a vendor, category, and currency.'
            : 'Only products owned by your vendor are listed here.',
        'caption' => 'Registered products',
        'code' => 'Code',
        'name' => 'Name',
        'category' => 'Category',
        'vendor' => 'Vendor',
        'currency' => 'Currency',
        'status' => 'Status',
        'approval' => 'Approval',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this product?',
        'empty' => 'No products yet.',
        'none' => '—',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'approval_pending' => 'Pending',
        'approval_approved' => 'Approved',
        'approval_rejected' => 'Rejected',
        'error_title' => 'Could not complete the action',
    ];

    $statusLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['status_'.$status->code] ?? $status->name);
    $approvalLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['approval_'.$status->code] ?? $status->name);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.products.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
        <div class="catalog-links">
            <a class="btn" href="{{ route('dash.drafts.index') }}">{{ app()->getLocale()==='ar'?'مسودات الموظفين':'Staff drafts' }}</a>
            <a class="btn" href="{{ route('dash.storeCategories') }}">{{ app()->getLocale()==='ar'?'تصنيفات المتاجر وExcel':'Store categories and Excel' }}</a>
            <a class="btn" href="{{ route('dash.products.index', empty($showTrashed) ? ['trashed' => 1] : []) }}">
                {{ empty($showTrashed)
                    ? ($isAr ? 'المحذوفات' : 'Trash').(isset($trashedCount) && $trashedCount > 0 ? ' ('.$trashedCount.')' : '')
                    : ($isAr ? 'المنتجات النشطة' : 'Active products') }}
            </a>
            <a class="btn" href="{{ route('dash.products.excel') }}">{{ $isAr ? 'استيراد وتصدير Excel' : 'Import / export Excel' }}</a>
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

    <section class="panel" aria-labelledby="products-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="products-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$products,'filters'=>['status'=>'pm_products_status','review'=>'um_admin_status_for_vendor_activities']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['code'] }}</th>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['category'] }}</th>
                        @if ($isAdmin)
                            <th scope="col">{{ $t['vendor'] }}</th>
                        @endif
                        <th scope="col">{{ $t['currency'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['approval'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $category = $categories->firstWhere('id', $product->category_id);
                            $currency = $currencies->firstWhere('id', $product->currency_id);
                            $status = $statuses->firstWhere('id', $product->status_id);
                            $approval = $adminStatuses->firstWhere('id', $product->admin_status);
                        @endphp
                        <tr>
                            <th scope="row">
                                @if (empty($showTrashed))
                                    <a href="{{ route('dash.products.edit', $product) }}"><bdi dir="ltr">{{ $product->product_code }}</bdi></a>
                                @else
                                    <bdi dir="ltr">{{ $product->product_code }}</bdi>
                                @endif
                            </th>
                            <td><strong>{{ $product->name }}</strong>
                                <small class="product-summary">{{ $isAr ? 'السعر من' : 'From' }} {{ $product->variations->min('price') ?? '—' }}
                                    · {{ $isAr ? 'المخزون' : 'Stock' }} {{ $product->variations->sum('quantity') }}</small>
                            </td>
                            <td>{{ $category?->name ?? $t['none'] }}</td>
                            @if ($isAdmin)
                                <td>{{ $product->vendor?->company_name ?? $t['none'] }}</td>
                            @endif
                            <td dir="ltr">{{ $currency ? $currency->code : $t['none'] }}</td>
                            <td><span class="status-pill">{{ $statusLabel($status) }}</span></td>
                            <td><span class="status-pill">{{ $approvalLabel($approval) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    @if (! empty($showTrashed))
                                        <form method="POST" action="{{ route('dash.products.restore', $product->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary">{{ $isAr ? 'استعادة' : 'Restore' }}</button>
                                        </form>
                                    @else
                                        <a class="btn btn-sidebar" href="{{ route('dash.products.edit', $product) }}">{{ $t['edit'] }}</a>
                                        <form method="POST" action="{{ route('dash.products.duplicate', $product) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sidebar">{{ $isAr ? 'نسخ' : 'Duplicate' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('dash.products.destroy', $product) }}" data-confirm="{{ $t['delete_confirm'] }}">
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
                            <td colspan="{{ $isAdmin ? 8 : 7 }}">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$products])

    </section>
@endsection
