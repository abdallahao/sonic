@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'تجهيز الطلب | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'تجهيز الطلب',
        'subtitle' => 'عرض ملخص الطلب والمنتجات وسجل الحالات وتحديث حالة التجهيز.',
        'back' => 'العودة إلى التجهيز والتوصيل',
        'summary_title' => 'ملخص الطلب',
        'summary_subtitle' => 'بيانات المشتري والتاجر والتوصيل والمبالغ.',
        'buyer' => 'المشتري',
        'seller' => 'التاجر',
        'driver' => 'السائق',
        'status' => 'الحالة',
        'date' => 'التاريخ',
        'address' => 'العنوان',
        'total' => 'الإجمالي',
        'delivery_fee' => 'رسوم التوصيل',
        'after_discount' => 'بعد الخصم',
        'unassigned' => 'غير معيّن',
        'items_title' => 'منتجات الطلب',
        'items_caption' => 'منتجات الطلب',
        'product' => 'المنتج',
        'quantity' => 'الكمية',
        'price' => 'السعر',
        'line_total' => 'الإجمالي',
        'items_empty' => 'لا توجد منتجات.',
        'timeline_title' => 'سجل حالات الطلب',
        'timeline_caption' => 'سجل حالات الطلب',
        'actor' => 'بواسطة',
        'time' => 'الوقت',
        'timeline_empty' => 'لا يوجد سجل حالات.',
        'action_title' => 'تحديث حالة الطلب',
        'action_subtitle' => 'اختر الإجراء المتاح للحالة الحالية.',
        'confirmed' => 'تأكيد الطلب',
        'preparing' => 'بدء التجهيز',
        'ready' => 'تحديد كجاهز',
        'no_action' => 'لا يوجد إجراء تجهيز متاح للحالة الحالية.',
        'error_title' => 'تعذر تنفيذ العملية',
        'none' => '—',
    ] : [
        'title' => 'Order Fulfillment | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Order Fulfillment',
        'subtitle' => 'View the order summary, items, status history and update fulfillment status.',
        'back' => 'Back to fulfillment',
        'summary_title' => 'Order summary',
        'summary_subtitle' => 'Buyer, seller, delivery and amount details.',
        'buyer' => 'Buyer',
        'seller' => 'Seller',
        'driver' => 'Driver',
        'status' => 'Status',
        'date' => 'Created at',
        'address' => 'Address',
        'total' => 'Total',
        'delivery_fee' => 'Delivery fee',
        'after_discount' => 'After discount',
        'unassigned' => 'Unassigned',
        'items_title' => 'Order items',
        'items_caption' => 'Order items',
        'product' => 'Product',
        'quantity' => 'Quantity',
        'price' => 'Price',
        'line_total' => 'Total',
        'items_empty' => 'No items.',
        'timeline_title' => 'Status timeline',
        'timeline_caption' => 'Status timeline',
        'actor' => 'Actor',
        'time' => 'Time',
        'timeline_empty' => 'No status history.',
        'action_title' => 'Update order status',
        'action_subtitle' => 'Choose the action available for the current status.',
        'confirmed' => 'Confirm order',
        'preparing' => 'Start preparing',
        'ready' => 'Mark as ready',
        'no_action' => 'No fulfillment action is available for the current status.',
        'error_title' => 'Could not complete the action',
        'none' => '—',
    ];

    $actionLabel = match ($nextStatus) {
        'confirmed' => $t['confirmed'],
        'preparing' => $t['preparing'],
        'ready' => $t['ready'],
        default => null,
    };
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.fulfillment.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="order-summary-title">
        <header class="panel-head">
            <div>
                <h2 id="order-summary-title">{{ $t['summary_title'] }}</h2>
                <p>{{ $t['summary_subtitle'] }}</p>
            </div>
            <span class="status-pill" dir="ltr">#{{ $order->id }}</span>
        </header>

        <dl class="details-grid">
            <div>
                <dt>{{ $t['buyer'] }}</dt>
                <dd>
                    <strong>{{ $order->buyer_name ?? $t['none'] }}</strong>
                    @if (! empty($order->buyer_mobile))
                        <span class="page-subtitle" dir="ltr">{{ $order->buyer_mobile }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ $t['seller'] }}</dt>
                <dd>{{ $order->seller_name ?? $t['none'] }}</dd>
            </div>
            <div>
                <dt>{{ $t['driver'] }}</dt>
                <dd>{{ $order->driver_name ?? $t['unassigned'] }}</dd>
            </div>
            <div>
                <dt>{{ $t['status'] }}</dt>
                <dd>
                    @include('layouts.order-status', ['record'=>$order])
                    @if (! empty($order->status_code))
                        <span class="page-subtitle" dir="ltr">{{ $order->status_code }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ $t['date'] }}</dt>
                <dd><span dir="ltr">{{ $order->created_at ?? $t['none'] }}</span></dd>
            </div>
            <div>
                <dt>{{ $t['address'] }}</dt>
                <dd>
                    @if (! empty($order->address_name) || ! empty($order->address_details) || ! empty($order->address_mobile))
                        @if (! empty($order->address_name))
                            <strong>{{ $order->address_name }}</strong>
                        @endif
                        @if (! empty($order->address_details))
                            <span>{{ $order->address_details }}</span>
                        @endif
                        @if (! empty($order->address_mobile))
                            <span class="page-subtitle" dir="ltr">{{ $order->address_mobile }}</span>
                        @endif
                    @else
                        {{ $t['none'] }}
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ $t['total'] }}</dt>
                <dd dir="ltr">{{ number_format((float) $order->total, 2, '.', ',') }}</dd>
            </div>
            <div>
                <dt>{{ $t['delivery_fee'] }}</dt>
                <dd dir="ltr">{{ number_format((float) $order->delivery_fee, 2, '.', ',') }}</dd>
            </div>
            <div>
                <dt>{{ $t['after_discount'] }}</dt>
                <dd dir="ltr">{{ number_format((float) $order->after_discount, 2, '.', ',') }}</dd>
            </div>
        </dl>
    </section>

    <section class="panel" aria-labelledby="order-items-title">
        <header class="panel-head">
            <div>
                <h2 id="order-items-title">{{ $t['items_title'] }}</h2>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['items_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['product'] }}</th>
                        <th scope="col">{{ $t['quantity'] }}</th>
                        <th scope="col">{{ $t['price'] }}</th>
                        <th scope="col">{{ $t['line_total'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row">{{ $item->product_name ?? $t['none'] }}</th>
                            <td dir="ltr">{{ $item->quantity }}</td>
                            <td dir="ltr">{{ number_format((float) $item->price, 2, '.', ',') }}</td>
                            <td dir="ltr">{{ number_format((float) $item->total, 2, '.', ',') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">{{ $t['items_empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="order-timeline-title">
        <header class="panel-head">
            <div>
                <h2 id="order-timeline-title">{{ $t['timeline_title'] }}</h2>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table">
                <caption>{{ $t['timeline_caption'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $t['status'] }}</th>
                        <th scope="col">{{ $t['actor'] }}</th>
                        <th scope="col">{{ $t['time'] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($timeline as $event)
                        <tr>
                            <td>
                                @include('layouts.order-status', ['record'=>$event])
                                @if (! empty($event->status_code))
                                    <span class="page-subtitle" dir="ltr">{{ $event->status_code }}</span>
                                @endif
                            </td>
                            <td>{{ $event->actor_name ?? $t['none'] }}</td>
                            <td><span dir="ltr">{{ $event->created_at ?? $t['none'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">{{ $t['timeline_empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="order-action-title">
        <header class="panel-head">
            <div>
                <h2 id="order-action-title">{{ $t['action_title'] }}</h2>
                <p>{{ $t['action_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            @if ($nextStatus !== null && $actionLabel !== null)
                <form method="POST" action="{{ route('dash.fulfillment.status', ['order' => $order->id]) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                    <button type="submit" class="btn btn-primary">{{ $actionLabel }}</button>
                </form>
            @else
                <p class="page-subtitle">{{ $t['no_action'] }}</p>
            @endif
        </div>
    </section>
@endsection
