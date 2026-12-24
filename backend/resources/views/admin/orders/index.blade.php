@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الطلبات | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'الطلبات',
        'subtitle' => 'متابعة طلبات المشترين ومراجعة حالتها وتفاصيلها.',
        'panel_title' => 'قائمة الطلبات',
        'panel_subtitle' => 'افتح الطلب لعرض تفاصيله الكاملة.',
        'caption' => 'قائمة طلبات المنصة',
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
        'empty' => 'لا توجد طلبات.',
        'error_title' => 'تعذر تنفيذ العملية',
    ] : [
        'title' => 'Orders | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Orders',
        'subtitle' => 'Track buyer orders and review their status and details.',
        'panel_title' => 'Orders list',
        'panel_subtitle' => 'Open an order to view its full details.',
        'caption' => 'Platform orders',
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
        'empty' => 'No orders.',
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
        <a class="btn" data-orders-export href="{{ route('dash.orders.export',request()->only(['q','from','to','status'])) }}">{{ $isAr ? 'تصدير CSV' : 'Export CSV' }}</a>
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

    <section class="panel" aria-labelledby="orders-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="orders-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        @include('layouts.filters',['rows'=>$orders,'filters'=>['status'=>'pm_order_status']])
        <div class="table-wrap" data-server-page>
            <table data-orders class="data-table">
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
                    @forelse ($orders as $order)
                        <tr>
                            <th scope="row"><a href="{{ route('dash.orders.show', ['order' => $order->id]) }}"><bdi dir="ltr">#{{ $order->id }}</bdi></a></th>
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
                            </td>
                            <td dir="ltr">{{ number_format((float) $order->total, 2, '.', ',') }}</td>
                            <td dir="ltr">{{ number_format((float) $order->after_discount, 2, '.', ',') }}</td>
                            <td>{{ $order->driver_name ?? $t['none'] }}</td>
                            <td>
                                @include('layouts.order-time')
                            </td>
                            <td>
                                <a class="btn btn-sidebar" href="{{ route('dash.orders.show', ['order' => $order->id]) }}">{{ $t['details'] }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">{{ $t['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
@include('layouts.pager',['rows'=>$orders])

    </section>
@endsection
