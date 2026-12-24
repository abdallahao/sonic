@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الكوبونات | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => 'الكوبونات',
        'subtitle' => $isAdmin
            ? 'إدارة جميع الكوبونات وربطها بالمتاجر والأنواع والتواريخ.'
            : 'إدارة كوبونات متجرك. أي تعديل يرسل الكوبون للمراجعة من الإدارة.',
        'create' => 'إضافة كوبون',
        'panel_title' => 'قائمة الكوبونات',
        'panel_subtitle' => $isAdmin
            ? 'كل الكوبونات في المنصة مرتبطة بمتجر ونوع وفترة صلاحية.'
            : 'تظهر هنا كوبونات متجرك فقط.',
        'caption' => 'الكوبونات المسجلة',
        'code' => 'الرمز',
        'name' => 'الاسم',
        'vendor' => 'المتجر',
        'type' => 'النوع',
        'value' => 'القيمة',
        'minimum' => 'الحد الأدنى',
        'amount' => 'عدد الاستخدامات',
        'dates' => 'الفترة',
        'status' => 'الحالة',
        'approval' => 'الموافقة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا الكوبون؟',
        'empty' => 'لا توجد كوبونات حتى الآن.',
        'none' => '—',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
        'type_percentage' => 'نسبة مئوية',
        'type_free_shipping' => 'شحن مجاني',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Coupons | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => 'Coupons',
        'subtitle' => $isAdmin
            ? 'Manage all coupons and link them to vendors, types, and dates.'
            : 'Manage your vendor coupons. Any write is sent for admin review.',
        'create' => 'Add coupon',
        'panel_title' => 'Coupons list',
        'panel_subtitle' => $isAdmin
            ? 'Every coupon on the platform is linked to a vendor, type, and validity period.'
            : 'Only coupons owned by your vendor are listed here.',
        'caption' => 'Registered coupons',
        'code' => 'Code',
        'name' => 'Name',
        'vendor' => 'Vendor',
        'type' => 'Type',
        'value' => 'Value',
        'minimum' => 'Minimum',
        'amount' => 'Usage cap',
        'dates' => 'Period',
        'status' => 'Status',
        'approval' => 'Approval',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this coupon?',
        'empty' => 'No coupons yet.',
        'none' => '—',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'approval_pending' => 'Pending',
        'approval_approved' => 'Approved',
        'approval_rejected' => 'Rejected',
        'type_percentage' => 'Percentage',
        'type_free_shipping' => 'Free shipping',
        'error_title' => 'Could not complete the action',
    ];

    $typeLabel = fn (?object $type): string => $type === null
        ? $t['none']
        : ($t['type_'.$type->code] ?? $type->name);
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
        <a class="btn btn-primary" href="{{ route('dash.coupons.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="coupons-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="coupons-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$coupons,'filters'=>['status'=>'enabled','review'=>'um_admin_status_for_vendor_activities','type'=>'vn_coupons_types']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['code'] }}</th>
                        <th scope="col">{{ $t['name'] }}</th>
                        @if ($isAdmin)
                            <th scope="col">{{ $t['vendor'] }}</th>
                        @endif
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['value'] }}</th>
                        <th scope="col">{{ $t['minimum'] }}</th>
                        <th scope="col">{{ $t['amount'] }}</th>
                        <th scope="col">{{ $t['dates'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['approval'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        @php
                            $type = $types->firstWhere('id', $coupon->type_id);
                            $approval = $adminStatuses->firstWhere('id', $coupon->admin_status);
                        @endphp
                        <tr>
                            <th scope="row" dir="ltr">{{ $coupon->code }}</th>
                            <td>{{ $coupon->name }}</td>
                            @if ($isAdmin)
                                <td>{{ $coupon->vendor_name ?? $t['none'] }}</td>
                            @endif
                            <td>{{ $typeLabel($type) }}</td>
                            <td dir="ltr">{{ $coupon->value }}</td>
                            <td dir="ltr">{{ $coupon->minimum_total }}</td>
                            <td dir="ltr">{{ $coupon->amount }}</td>
                            <td dir="ltr">{{ $coupon->starting_date }} — {{ $coupon->ended_date }}</td>
                            <td><span class="status-pill">{{ $coupon->status ? $t['status_active'] : $t['status_inactive'] }}</span></td>
                            <td><span class="status-pill">{{ $approvalLabel($approval) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.coupons.edit', $coupon->id) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.coupons.destroy', $coupon->id) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 11 : 10 }}">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$coupons])

    </section>
@endsection
