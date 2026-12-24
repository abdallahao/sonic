@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => 'الخيارات | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => 'الخيارات',
        'subtitle' => $isAdmin
            ? 'اضغط على أي منتج لعرض خياراته وأسعاره ومخزونه.'
            : 'اضغط على أي منتج لعرض خيارات منتجات متجرك.',
        'create' => 'إضافة خيار',
        'manage' => 'إدارة الخيارات',
        'panel_title' => 'قائمة الخيارات',
        'panel_subtitle' => $isAdmin
            ? 'كل منتج مجمّع مع خياراته في قائمة منسدلة واحدة.'
            : 'منتجات متجرك مجمّعة مع خياراتها في قائمة منسدلة واحدة.',
        'vendor' => 'المتجر',
        'price' => 'السعر',
        'stock' => 'المخزون',
        'total_stock' => 'إجمالي المخزون',
        'attributes' => 'الخصائص',
        'actions' => 'الإجراءات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'delete_confirm' => 'هل تريد حذف هذا الخيار؟',
        'empty' => 'لا توجد خيارات حتى الآن.',
        'none' => '—',
        'error_title' => 'تعذر تنفيذ العملية',
        'count_label' => 'خيار',
        'count_plural' => 'خيارات',
    ] : [
        'title' => 'Variations | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => 'Variations',
        'subtitle' => $isAdmin
            ? 'Click any product to expand its variations, prices, and stock.'
            : 'Click any product to expand variations for your own store.',
        'create' => 'Add variation',
        'manage' => 'Manage variations',
        'panel_title' => 'Variations list',
        'panel_subtitle' => $isAdmin
            ? 'Each product is grouped with its variations in a collapsible dropdown.'
            : 'Your products are grouped with their variations in a collapsible dropdown.',
        'vendor' => 'Vendor',
        'price' => 'Price',
        'stock' => 'Stock',
        'total_stock' => 'Total stock',
        'attributes' => 'Attributes',
        'actions' => 'Actions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_confirm' => 'Delete this variation?',
        'empty' => 'No variations yet.',
        'none' => '—',
        'error_title' => 'Could not complete the action',
        'count_label' => 'variation',
        'count_plural' => 'variations',
    ];

    $groups = $variations->groupBy('product_id');
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('dash.variations.create') }}">@include('layouts.icon', ['icon'=>'plus']) {{ $t['create'] }}</a>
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

    <section class="panel" aria-labelledby="variations-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="variations-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="product-group-list">
            @forelse ($groups as $productId => $items)
                @php
                    $first = $items->first();
                    $product = $first->product;
                    $count = $items->count();
                    $minPrice = (float) $items->min('price');
                    $maxPrice = (float) $items->max('price');
                    $totalQty = (int) $items->sum('quantity');
                    $priceText = $minPrice === $maxPrice
                        ? number_format($minPrice, 2, '.', '')
                        : number_format($minPrice, 2, '.', '').' – '.number_format($maxPrice, 2, '.', '');
                @endphp
                <details class="product-group">
                    <summary class="product-group-summary">
                        <div class="product-group-title">
                            <span class="product-group-caret" aria-hidden="true">▾</span>
                            <strong>{{ $product?->name ?? $t['none'] }}</strong>
                            @if ($product)
                                <span class="field-help" dir="ltr">({{ $product->product_code }})</span>
                            @endif
                        </div>
                        <div class="product-group-meta">
                            @if ($isAdmin && $product?->vendor)
                                <span class="field-help">{{ $product->vendor->company_name }}</span>
                            @endif
                            <span class="status-pill">{{ $count }} {{ $count === 1 ? $t['count_label'] : $t['count_plural'] }}</span>
                            <span class="product-group-stat" dir="ltr">{{ $priceText }}</span>
                            <span class="product-group-stat">{{ $t['stock'] }}: <strong dir="ltr">{{ $totalQty }}</strong></span>
                            @if ($product)
                                <a class="btn btn-sidebar product-group-action" href="{{ route('dash.variations.create', ['product_id' => $product->id]) }}">{{ $t['manage'] }}</a>
                            @endif
                        </div>
                    </summary>

                    <div class="table-wrap product-group-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ $t['attributes'] }}</th>
                                    <th scope="col">{{ $t['price'] }}</th>
                                    <th scope="col">{{ $t['stock'] }}</th>
                                    <th class="actions-heading" scope="col">{{ $t['actions'] }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $variation)
                                    @php
                                        $mapped = $attributes->get($variation->id, collect());
                                    @endphp
                                    <tr>
                                        <td>
                                            @forelse ($mapped as $row)
                                                <span>{{ $row->type_name }}: {{ $row->value_name }}</span>@if (! $loop->last)<span>, </span>@endif
                                            @empty
                                                {{ $t['none'] }}
                                            @endforelse
                                        </td>
                                        <td dir="ltr">{{ number_format((float) $variation->price, 2, '.', '') }}</td>
                                        <td dir="ltr">{{ $variation->quantity }}</td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="btn btn-sidebar" href="{{ route('dash.variations.edit', $variation) }}">{{ $t['edit'] }}</a>
                                                <form method="POST" action="{{ route('dash.variations.destroy', $variation) }}" data-confirm="{{ $t['delete_confirm'] }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sidebar">{{ $t['delete'] }}</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <p class="page-subtitle panel-body">{{ $t['empty'] }}</p>
            @endforelse
        </div>
    </section>
@endsection
