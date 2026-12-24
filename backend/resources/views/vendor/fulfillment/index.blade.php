@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'التجهيز والتوصيل | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'التجهيز والتوصيل',
        'subtitle' => 'متابعة الطلبات قيد التجهيز وتفاصيل التوصيل.',
        'panel_title' => 'الطلبات قيد التجهيز',
        'panel_subtitle' => $isAdmin
            ? 'كل الطلبات التي تحتاج إلى تجهيز.'
            : 'طلبات متجرك التي تحتاج إلى تجهيز.',
        'caption' => 'قائمة طلبات التجهيز',
        'order' => 'رقم الطلب',
        'buyer' => 'المشتري',
        'seller' => 'التاجر',
        'items' => 'المنتجات',
        'status' => 'الحالة',
        'total' => 'الإجمالي',
        'after_discount' => 'بعد الخصم',
        'driver' => 'السائق',
        'created_at' => 'التاريخ',
        'actions' => 'الإجراءات',
        'details' => 'التفاصيل',
        'unassigned' => 'غير مسند',
        'none' => '—',
        'empty' => 'لا توجد طلبات للتجهيز.',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Fulfillment | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Fulfillment',
        'subtitle' => 'Track orders being prepared and their delivery details.',
        'panel_title' => 'Orders to prepare',
        'panel_subtitle' => $isAdmin
            ? 'All orders that need to be prepared.'
            : 'Your store orders that need to be prepared.',
        'caption' => 'Fulfillment orders list',
        'order' => 'Order number',
        'buyer' => 'Buyer',
        'seller' => 'Seller',
        'items' => 'Items',
        'status' => 'Status',
        'total' => 'Total',
        'after_discount' => 'After discount',
        'driver' => 'Driver',
        'created_at' => 'Created at',
        'actions' => 'Actions',
        'details' => 'Details',
        'unassigned' => 'Unassigned',
        'none' => '—',
        'empty' => 'No orders to fulfill.',
        'error_title' => 'Could not complete the action',
    ];
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head fulfillment-head">
        <div>
            <p class="eyebrow">{{ $isAr ? 'الطلبات والتوصيل' : 'Orders & delivery' }}</p>
            <h1>{{ $t['heading'] }}</h1>
            @include('layouts.page-guide')
        </div>
        <a class="btn refresh-orders" href="{{ route('dash.fulfillment.index') }}">
            <svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 10a8.2 8.2 0 1 0-.6 6M20 4v6h-6"/>
            </svg>
            {{ $isAr ? 'تحديث الطلبات' : 'Refresh orders' }}
        </a>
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

    <section class="panel fulfillment" aria-labelledby="fulfillment-panel-title">
        <header class="panel-head">
            @include('layouts.icon', ['icon'=>'package'])
            <h2 id="fulfillment-panel-title">{{ $t['panel_title'] }}</h2>
            <span class="badge">{{ $orders->count() }}</span>
        </header>

        @if ($orders->isEmpty())
            <div class="queue-empty">
                <svg viewBox="0 0 240 128" width="220" height="118" fill="none" aria-hidden="true"
                     stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" stroke-width="1.8">
                    <g opacity=".55">
                        <path stroke-dasharray="4 6" d="M21 82c-3 44 63-43 37-38S54 92 95 82m54-25c30-35 61 57 72-1"/>
                        <circle cx="21" cy="77" r="4"/><circle cx="221" cy="51" r="4"/>
                        <path d="M77 22h10m-5-5v10m83-5h8m-4-4v8M60 97h8m-4-4v8"/>
                    </g>
                    <path fill="var(--selected)" d="m81 46 39-21 39 21v44l-39 21-39-21z"/>
                    <path fill="currentColor" opacity=".18" d="m81 46 39-21 39 21-39 21z"/>
                    <path d="m81 46 39 21 39-21m-39 21v44M101 36l39 21v15l-9 5V62L92 41m-1 42 12 6"/>
                    <circle cx="159" cy="91" r="19" fill="var(--surface)" stroke="var(--success)"/>
                    <path d="m150 91 6 6 12-13" stroke="var(--success)" stroke-width="3"/>
                </svg>
                <h3>{{ $t['empty'] }}</h3>
                <p>{{ $isAr ? 'ستظهر الطلبات الجديدة هنا عندما تحتاج إلى تجهيز.' : 'New orders will appear here when they need preparation.' }}</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption>{{ $t['caption'] }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ $t['order'] }}</th>
                            <th scope="col">{{ $t['buyer'] }}</th>
                            <th scope="col">{{ $t['seller'] }}</th>
                            <th scope="col">{{ $t['items'] }}</th>
                            <th scope="col">{{ $t['status'] }}</th>
                            <th scope="col">{{ $t['total'] }}</th>
                            <th scope="col">{{ $t['after_discount'] }}</th>
                            <th scope="col">{{ $t['driver'] }}</th>
                            <th scope="col">{{ $t['created_at'] }}</th>
                            <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <th scope="row"><a href="{{ route('dash.fulfillment.show', ['order' => $order->id]) }}"><bdi dir="ltr">#{{ $order->id }}</bdi></a></th>
                                <td>
                                    <strong>{{ $order->buyer_name ?? $t['none'] }}</strong>
                                    @if (! empty($order->buyer_mobile))
                                        <span class="page-subtitle" dir="ltr">{{ $order->buyer_mobile }}</span>
                                    @endif
                                </td>
                                <td>{{ $order->seller_name ?? $t['none'] }}</td>
                                <td>{{ $order->items_summary ?? $t['none'] }}</td>
                                <td>
                                    @include('layouts.order-status', ['record'=>$order])
                                    @if (! empty($order->status_code))
                                        <span class="page-subtitle" dir="ltr">{{ $order->status_code }}</span>
                                    @endif
                                </td>
                                <td dir="ltr">{{ number_format((float) $order->total, 2, '.', ',') }}</td>
                                <td dir="ltr">{{ number_format((float) $order->after_discount, 2, '.', ',') }}</td>
                                <td>
                                    @if (! empty($order->driver_name))
                                        {{ $order->driver_name }}
                                    @else
                                        {{ $t['unassigned'] }}
                                    @endif
                                </td>
                                <td>
                                    @include('layouts.order-time')
                                </td>
                                <td>
                                    <a class="btn btn-sidebar" href="{{ route('dash.fulfillment.show', ['order' => $order->id]) }}">{{ $t['details'] }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
