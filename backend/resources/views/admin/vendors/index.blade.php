@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'المتاجر | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'المتاجر',
        'subtitle' => 'إدارة المتاجر وأنواعها وحالاتها وفروعها وبيانات الموقع.',
        'create' => 'إضافة متجر',
        'panel_title' => 'قائمة المتاجر',
        'panel_subtitle' => 'كل متجر مرتبط بحساب يحمل دور التاجر.',
        'caption' => 'المتاجر المسجلة',
        'name' => 'اسم المتجر',
        'type' => 'النوع',
        'status' => 'الحالة',
        'owner' => 'حساب التاجر',
        'parent' => 'المتجر الأب',
        'location' => 'الموقع',
        'hours' => 'ساعات العمل',
        'distance' => 'أقصى مسافة',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا المتجر؟',
        'empty' => 'لا توجد متاجر حتى الآن.',
        'none' => '—',
        'km' => 'كم',
        'type_restaurant' => 'مطعم',
        'type_grocery' => 'بقالة',
        'type_pharmacy' => 'صيدلية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_pending' => 'قيد المراجعة',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Vendors | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Vendors',
        'subtitle' => 'Manage vendors, their types, statuses, branches, and location details.',
        'create' => 'Add vendor',
        'panel_title' => 'Vendors list',
        'panel_subtitle' => 'Every vendor is linked to an account holding the Vendor role.',
        'caption' => 'Registered vendors',
        'name' => 'Company name',
        'type' => 'Type',
        'status' => 'Status',
        'owner' => 'Vendor account',
        'parent' => 'Parent vendor',
        'location' => 'Location',
        'hours' => 'Working hours',
        'distance' => 'Max distance',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this vendor?',
        'empty' => 'No vendors yet.',
        'none' => '—',
        'km' => 'km',
        'type_restaurant' => 'Restaurant',
        'type_grocery' => 'Grocery',
        'type_pharmacy' => 'Pharmacy',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_pending' => 'Pending',
        'error_title' => 'Could not complete the action',
    ];

    $typeLabel = fn (?object $type): string => $type === null
        ? $t['none']
        : ($t['type_'.$type->code] ?? $type->name);
    $statusLabel = fn (?object $status): string => $status === null
        ? $t['none']
        : ($t['status_'.$status->code] ?? $status->name);
    $timeLabel = fn (?string $time): string => $time === null ? '' : substr($time, 0, 5);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.vendors.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="vendors-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="vendors-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$vendors,'filters'=>['status'=>'vn_vendors_status','type'=>'vn_types_of_vendors']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['name'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['owner'] }}</th>
                        <th scope="col">{{ $t['parent'] }}</th>
                        <th scope="col">{{ $t['location'] }}</th>
                        <th scope="col">{{ $t['hours'] }}</th>
                        <th scope="col">{{ $t['distance'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    
                    @forelse ($vendors as $vendor)
                        @php
                            $type = $types->firstWhere('id', $vendor->type_id);
                            $status = $statuses->firstWhere('id', $vendor->status_id);
                            $location = is_array($vendor->location) ? $vendor->location : [];
                            $lat = is_numeric($location['lat'] ?? null) ? $location['lat'] : null;
                            $lng = is_numeric($location['lng'] ?? null) ? $location['lng'] : null;
                        @endphp
                        <tr>
                            <th scope="row">
                                <div>{{ $vendor->company_name }}
                                    @if (! empty($vendor->product_code_prefix))
                                        <small dir="ltr">({{ $vendor->product_code_prefix }})</small>
                                    @endif
                                    @if (! empty($vendor->is_primary))
                                        <span class="status-pill">{{ $isAr ? 'رئيسي' : 'Primary' }}</span>
                                    @endif
                                </div>
                                @php
                                    $childBranches = $vendor->branches;
                                @endphp
                                @if ($vendor->parent_id === null)
                                    @if ($childBranches->isNotEmpty())
                                        <details @if(request()->filled('q') && $childBranches->contains(fn($b) => str_contains(mb_strtolower($b->company_name), mb_strtolower((string) request('q'))))) open @endif style="margin-block-start: 6px; font-weight: 400;">
                                            <summary style="cursor: pointer;">{{ $isAr ? 'عرض الفروع' : 'Show branches' }} ({{ $childBranches->count() }})</summary>
                                            <ul style="margin: 6px 0 0; padding-inline-start: 18px;">
                                                @foreach ($childBranches as $branch)
                                                    <li>
                                                        {{ $branch->company_name }}
                                                        @if (! empty($branch->is_primary))
                                                            <small>({{ $isAr ? 'رئيسي' : 'Primary' }})</small>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @else
                                        <small class="field-help">{{ $isAr ? 'بانتظار فرع فعّال لإتاحة التفعيل.' : 'An active branch is required before activation.' }}</small>
                                    @endif
                                @endif
                            </th>
                            <td>{{ $typeLabel($type) }}</td>
                            <td><span class="status-pill">{{ $statusLabel($status) }}</span></td>
                            <td>
                                @if ($vendor->user)
                                    {{ $vendor->user->full_name }}
                                    <span dir="ltr">{{ $vendor->user->mobile_no }}</span>
                                @else
                                    {{ $t['none'] }}
                                @endif
                            </td>
                            <td>{{ $vendor->parent?->company_name ?? $t['none'] }}</td>
                            <td dir="ltr">
                                @if ($lat !== null && $lng !== null)
                                    {{ $lat }}, {{ $lng }}
                                @else
                                    {{ $t['none'] }}
                                @endif
                            </td>
                            <td dir="ltr">{{ $timeLabel($vendor->starting_time) }} - {{ $timeLabel($vendor->closing_time) }}</td>
                            <td dir="ltr">{{ rtrim(rtrim(number_format((float) $vendor->maximum_distance, 2, '.', ''), '0'), '.') }} {{ $t['km'] }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.vendors.edit', $vendor) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.vendors.destroy', $vendor) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" @disabled($protectedIds->contains($vendor->id)) @if($protectedIds->contains($vendor->id)) title="{{ $isAr ? 'لا يمكن حذف آخر فرع فعّال لمتجر نشط.' : 'Cannot delete the last active branch of an active store.' }}" @endif class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                @if (request()->hasAny(['q', 'status', 'type', 'from', 'to']) && (request('q') || request('status') || request('type') || request('from') || request('to')))
                                    {{ $isAr ? 'لا توجد نتائج مطابقة للفلاتر الحالية.' : 'No vendors match the current filters.' }}
                                    <a class="btn" href="{{ route('dash.vendors.index') }}" style="margin-inline-start:8px">{{ $isAr ? 'مسح الفلاتر' : 'Reset filters' }}</a>
                                @else
                                    {{ $t['empty'] }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$vendors])

    </section>
@endsection
