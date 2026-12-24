@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $roleName = $role ?? ($isAdmin ? 'Admin' : 'Vendor');
    $roleLabel = match ($roleName) {
        'Admin' => $isAr ? 'مدير' : 'Admin',
        'Vendor' => $isAr ? 'تاجر' : 'Vendor',
        default => $isAr ? 'مستخدم' : 'User',
    };
    $t = $isAr ? [
        'title' => 'لوحة التحكم | Sonic',
        'eyebrow' => 'نظرة عامة',
        'heading' => 'لوحة التحكم',
        'greeting' => 'مرحباً',
        'subtitle' => 'ملخص سريع لطلبات المنصة والمتاجر والسائقين.',
        'stats_label' => 'إحصائيات المنصة',
        'orders_label' => 'إجمالي الطلبات',
        'orders_hint' => 'جميع الطلبات المسجلة في المنصة',
        'vendors_label' => 'إجمالي المتاجر',
        'vendors_hint' => 'المتاجر المسجلة في المنصة',
        'drivers_label' => 'إجمالي السائقين',
        'drivers_hint' => 'السائقون المسجلون في المنصة',
        'recent_title' => 'أحدث الطلبات',
        'recent_subtitle' => 'آخر الطلبات الواردة على المنصة.',
        'recent_caption' => 'أحدث الطلبات',
        'recent_empty' => 'لا توجد طلبات حديثة.',
        'order' => 'رقم الطلب',
        'buyer' => 'المشتري',
        'seller' => 'التاجر',
        'status' => 'الحالة',
        'total' => 'الإجمالي',
        'driver' => 'السائق',
        'created_at' => 'تاريخ الإنشاء',
        'actions' => 'الإجراءات',
        'details' => 'التفاصيل',
        'unassigned' => 'غير مسند',
        'none' => '—',
        'drivers_title' => 'مواقع السائقين النشطين',
        'drivers_subtitle' => 'المواقع الحالية للسائقين النشطين على المنصة.',
        'drivers_caption' => 'مواقع السائقين النشطين',
        'drivers_empty' => 'لا توجد مواقع سائقين نشطة متاحة.',
        'driver_name' => 'السائق',
        'active' => 'نشط',
        'coordinates' => 'الإحداثيات',
        'map' => 'الخريطة',
        'view_on_map' => 'عرض على الخريطة',
    ] : [
        'title' => 'Dashboard | Sonic',
        'eyebrow' => 'Overview',
        'heading' => 'Dashboard',
        'greeting' => 'Welcome',
        'subtitle' => 'A quick summary of platform orders, vendors, and drivers.',
        'stats_label' => 'Platform statistics',
        'orders_label' => 'Total orders',
        'orders_hint' => 'All orders recorded on the platform',
        'vendors_label' => 'Total vendors',
        'vendors_hint' => 'Vendors registered on the platform',
        'drivers_label' => 'Total drivers',
        'drivers_hint' => 'Drivers registered on the platform',
        'recent_title' => 'Recent orders',
        'recent_subtitle' => 'The latest orders received on the platform.',
        'recent_caption' => 'Recent orders',
        'recent_empty' => 'No recent orders.',
        'order' => 'Order number',
        'buyer' => 'Buyer',
        'seller' => 'Seller',
        'status' => 'Status',
        'total' => 'Total',
        'driver' => 'Driver',
        'created_at' => 'Created at',
        'actions' => 'Actions',
        'details' => 'Details',
        'unassigned' => 'Unassigned',
        'none' => '—',
        'drivers_title' => 'Active driver locations',
        'drivers_subtitle' => 'Current locations of active drivers on the platform.',
        'drivers_caption' => 'Active driver locations',
        'drivers_empty' => 'No active driver locations available.',
        'driver_name' => 'Driver',
        'active' => 'Active',
        'coordinates' => 'Coordinates',
        'map' => 'Map',
        'view_on_map' => 'View on map',
    ];
    $recentOrders = $recentOrders ?? collect();
    $driverLocations = $driverLocations ?? collect();
    $totals = $totals ?? [];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['greeting'] }}{{ $isAr ? '، ' : ', ' }}{{ $user?->full_name }}</p>
        </div>
        <span class="badge">{{ $roleLabel }}</span>
    </header>

    <section class="stats-grid" aria-label="{{ $t['stats_label'] }}">
        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                @include('layouts.icon', ['icon'=>'shopping-bag'])
            </span>
            <div>
                <p class="stat-label">{{ $t['orders_label'] }}</p>
                <p class="stat-value" data-stat="orders">{{ (int) ($totals['orders'] ?? 0) }}</p>
                <p class="stat-hint">{{ $t['orders_hint'] }}</p>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                @include('layouts.icon', ['icon'=>'store'])
            </span>
            <div>
                <p class="stat-label">{{ $t['vendors_label'] }}</p>
                <p class="stat-value" data-stat="vendors">{{ (int) ($totals['vendors'] ?? 0) }}</p>
                <p class="stat-hint">{{ $t['vendors_hint'] }}</p>
            </div>
        </article>

        <article class="stat-card">
            <span class="stat-icon" aria-hidden="true">
                @include('layouts.icon', ['icon'=>'truck'])
            </span>
            <div>
                <p class="stat-label">{{ $t['drivers_label'] }}</p>
                <p class="stat-value" data-stat="drivers">{{ (int) ($totals['drivers'] ?? 0) }}</p>
                <p class="stat-hint">{{ $t['drivers_hint'] }}</p>
            </div>
        </article>
    </section>

    <section class="panel" aria-labelledby="recent-orders-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="recent-orders-panel-title">{{ $t['recent_title'] }}</h2>
                <p>{{ $t['recent_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table" data-table="recent-orders">
                <caption>{{ $t['recent_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['order'] }}</th>
                        <th scope="col">{{ $t['buyer'] }}</th>
                        <th scope="col">{{ $t['seller'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['total'] }}</th>
                        <th scope="col">{{ $t['driver'] }}</th>
                        <th scope="col">{{ $t['created_at'] }}</th>
                        <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $row)
                        <tr>
                            <th scope="row" dir="ltr">{{ $row->id }}</th>
                            <td>{{ $row->buyer_name ?? $t['none'] }}</td>
                            <td>{{ $row->seller_name ?? $t['none'] }}</td>
                            <td>
                                @include('layouts.order-status', ['record'=>$row])
                            </td>
                            <td dir="ltr">{{ number_format((float) ($row->total ?? 0), 2, '.', ',') }}</td>
                            <td>{{ $row->driver_name ?? $t['unassigned'] }}</td>
                            <td>
                                <span dir="ltr">{{ $row->created_at ?? $t['none'] }}</span>
                            </td>
                            <td>
                                @if (\Illuminate\Support\Facades\Route::has('dash.orders.show'))
                                    <a class="btn btn-sidebar" href="{{ route('dash.orders.show', ['order' => $row->id]) }}">{{ $t['details'] }}</a>
                                @else
                                    <span>{{ $t['none'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">{{ $t['recent_empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="driver-locations-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="driver-locations-panel-title">{{ $t['drivers_title'] }}</h2>
                <p>{{ $t['drivers_subtitle'] }}</p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table" data-table="driver-locations">
                <caption>{{ $t['drivers_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['driver_name'] }}</th>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['coordinates'] }}</th>
                        <th scope="col">{{ $t['map'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($driverLocations as $row)
                        <tr>
                            <th scope="row">{{ $row->name }}</th>
                            <td>
                                <span class="status-pill status-pill-success">{{ $t['active'] }}</span>
                            </td>
                            <td>
                                <span dir="ltr">{{ $row->lat }}, {{ $row->lng }}</span>
                            </td>
                            <td>
                                <a class="btn btn-sidebar" href="{{ $row->map_url }}" target="_blank" rel="noopener noreferrer">{{ $t['view_on_map'] }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ $t['drivers_empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
