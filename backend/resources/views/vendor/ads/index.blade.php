@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الإعلانات | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => 'الإعلانات',
        'subtitle' => $isAdmin
            ? 'إدارة جميع الإعلانات وربطها بالمتاجر والفترات الزمنية.'
            : 'إدارة إعلانات متجرك. أي تعديل يرسل الإعلان للمراجعة من الإدارة.',
        'create' => 'إضافة إعلان',
        'panel_title' => 'قائمة الإعلانات',
        'panel_subtitle' => $isAdmin
            ? 'كل الإعلانات في المنصة مرتبطة بمتجر وفترة صلاحية.'
            : 'تظهر هنا إعلانات متجرك فقط.',
        'caption' => 'الإعلانات المسجلة',
        'name' => 'الاسم',
        'description' => 'الوصف',
        'vendor' => 'المتجر',
        'dates' => 'الفترة',
        'status' => 'الحالة',
        'approval' => 'الموافقة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا الإعلان؟',
        'empty' => 'لا توجد إعلانات حتى الآن.',
        'none' => '—',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Ads | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => 'Ads',
        'subtitle' => $isAdmin
            ? 'Manage all ads and link them to vendors and date ranges.'
            : 'Manage your vendor ads. Any write is sent for admin review.',
        'create' => 'Add ad',
        'panel_title' => 'Ads list',
        'panel_subtitle' => $isAdmin
            ? 'Every ad on the platform is linked to a vendor and a validity period.'
            : 'Only ads owned by your vendor are listed here.',
        'caption' => 'Registered ads',
        'name' => 'Name',
        'description' => 'Description',
        'vendor' => 'Vendor',
        'dates' => 'Period',
        'status' => 'Status',
        'approval' => 'Approval',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this ad?',
        'empty' => 'No ads yet.',
        'none' => '—',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'approval_pending' => 'Pending',
        'approval_approved' => 'Approved',
        'approval_rejected' => 'Rejected',
        'error_title' => 'Could not complete the action',
    ];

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
        <a class="btn btn-primary" href="{{ route('dash.ads.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="ads-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="ads-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$ads,'filters'=>['status'=>'enabled','review'=>'um_admin_status_for_vendor_activities']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['description'] }}</th>
                        @if ($isAdmin)
                            <th scope="col">{{ $t['vendor'] }}</th>
                        @endif
                        <th scope="col">{{ $t['dates'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['approval'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ads as $ad)
                        @php
                            $approval = $adminStatuses->firstWhere('id', $ad->admin_status);
                        @endphp
                        <tr>
                            <td>{{ $ad->name }}</td>
                            <td>{{ $ad->description ?? $t['none'] }}</td>
                            @if ($isAdmin)
                                <td>{{ $ad->vendor_name ?? $t['none'] }}</td>
                            @endif
                            <td dir="ltr">{{ $ad->starting_date }} — {{ $ad->ended_date }}</td>
                            <td><span class="status-pill">{{ $ad->status ? $t['status_active'] : $t['status_inactive'] }}</span></td>
                            <td><span class="status-pill">{{ $approvalLabel($approval) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.ads.edit', $ad->id) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.ads.destroy', $ad->id) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 7 : 6 }}">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$ads])

    </section>
@endsection
