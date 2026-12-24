@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'السائقون | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'السائقون',
        'subtitle' => 'إدارة السائقين وحساباتهم ورخصهم وأنواعهم وحالاتهم ومواقعهم.',
        'create' => 'إضافة سائق',
        'panel_title' => 'قائمة السائقين',
        'panel_subtitle' => 'كل سائق مرتبط بحساب يحمل دور السائق.',
        'caption' => 'السائقون المسجلون',
        'driver' => 'السائق',
        'license' => 'رخصة القيادة',
        'license_expiry' => 'تاريخ الانتهاء',
        'type' => 'النوع',
        'status' => 'الحالة',
        'location' => 'الموقع',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا السائق؟',
        'empty' => 'لا يوجد سائقون حتى الآن.',
        'none' => '—',
        'type_car' => 'سيارة',
        'type_motorcycle' => 'دراجة نارية',
        'type_bicycle' => 'دراجة هوائية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_suspended' => 'موقوف',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Drivers | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Drivers',
        'subtitle' => 'Manage drivers, their accounts, licenses, types, statuses, and locations.',
        'create' => 'Add driver',
        'panel_title' => 'Drivers list',
        'panel_subtitle' => 'Every driver is linked to an account holding the Driver role.',
        'caption' => 'Registered drivers',
        'driver' => 'Driver',
        'license' => 'Driving license',
        'license_expiry' => 'Expiry date',
        'type' => 'Type',
        'status' => 'Status',
        'location' => 'Location',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this driver?',
        'empty' => 'No drivers yet.',
        'none' => '—',
        'type_car' => 'Car',
        'type_motorcycle' => 'Motorcycle',
        'type_bicycle' => 'Bicycle',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_suspended' => 'Suspended',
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
        <a class="btn btn-primary" href="{{ route('dash.drivers.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="drivers-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="drivers-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$drivers,'filters'=>['status'=>'dr_drivers_status','type'=>'dr_drivers_types']])
        <div class="table-wrap" data-server-page>
            <table class="data-table">
                <caption>{{ $t['caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['driver'] }}</th>
                        <th scope="col">{{ $t['license'] }}</th>
                        <th scope="col">{{ $t['type'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['location'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($drivers as $driver)
                        @php
                            $type = $types->firstWhere('id', $driver->type_id);
                            $status = $statuses->firstWhere('id', $driver->status_id);
                            $location = is_array($driver->location) ? $driver->location : [];
                            $lat = is_numeric($location['lat'] ?? null) ? $location['lat'] : null;
                            $lng = is_numeric($location['lng'] ?? null) ? $location['lng'] : null;
                        @endphp
                        <tr>
                            <th scope="row">
                                @if ($driver->user)
                                    {{ $driver->user->full_name }}
                                    <span dir="ltr">{{ $driver->user->mobile_no }}</span>
                                @else
                                    {{ $t['none'] }}
                                @endif
                            </th>
                            <td>
                                <span dir="ltr">{{ $driver->driving_license_no }}</span><br>
                                <span dir="ltr">
                                    {{ $t['license_expiry'] }}:
                                    {{ $driver->driving_license_ended !== null ? substr((string) $driver->driving_license_ended, 0, 10) : $t['none'] }}
                                </span>
                            </td>
                            <td>{{ $typeLabel($type) }}</td>
                            <td><span class="status-pill">{{ $statusLabel($status) }}</span></td>
                            <td dir="ltr">
                                @if ($lat !== null && $lng !== null)
                                    {{ $lat }}, {{ $lng }}
                                @else
                                    {{ $t['none'] }}
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sidebar" href="{{ route('dash.drivers.edit', $driver) }}">{{ $t['edit'] }}</a>
                                    <form method="POST" action="{{ route('dash.drivers.destroy', $driver) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$drivers])

    </section>
@endsection
