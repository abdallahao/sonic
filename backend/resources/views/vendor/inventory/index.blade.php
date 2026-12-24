@extends('layouts.dashboard')
@php
    $isAr = app()->getLocale() === 'ar';
    $title = ($isAr ? 'المخزون السريع' : 'Quick inventory').' | Sonic';
    $grouped = $rows->getCollection()->groupBy('product_id');
    $autoOpen = trim((string) request('q')) !== '' || in_array($stockFilter, ['low', 'out'], true);
@endphp
@section('title', $title)
@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $isAdmin ? ($isAr ? 'إدارة المنصة' : 'Platform management') : ($isAr ? 'لوحة التاجر' : 'Vendor panel') }}</p>
            <h1>{{ $isAr ? 'المخزون السريع' : 'Quick inventory' }}</h1>
            <p class="page-subtitle">{{ $isAr ? 'اضغط على أي منتج لعرض خياراته وتعديل أسعارها وكمياتها مباشرةً دفعة واحدة.' : 'Click any product to expand its variations and edit prices and quantities in one batch.' }}</p>
        </div>
    </header>

    <section class="panel">
        <form method="get" class="table-tools" data-server-filters role="search">
            <label>{{ $isAr ? 'بحث' : 'Search' }}
                <input class="input" name="q" type="search" maxlength="150" value="{{ request('q') }}" placeholder="{{ $isAr ? 'اسم أو رمز المنتج' : 'Product name or code' }}" autocomplete="off">
            </label>
            <label>{{ $isAr ? 'حالة المخزون' : 'Stock status' }}
                <select class="input" name="stock">
                    <option value="all" @selected($stockFilter === 'all')>{{ $isAr ? 'الكل' : 'All' }}</option>
                    <option value="low" @selected($stockFilter === 'low')>{{ $isAr ? 'منخفض (1–5)' : 'Low stock (1–5)' }}</option>
                    <option value="out" @selected($stockFilter === 'out')>{{ $isAr ? 'نفد (0)' : 'Out of stock (0)' }}</option>
                </select>
            </label>
            <label>{{ $isAr ? 'عدد الصفوف' : 'Rows' }}
                <select class="input" name="per_page">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($rows->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
<button class="btn btn-primary" type="submit">{{ $isAr ? 'تطبيق' : 'Apply' }}</button>
            <a class="btn" href="{{ route('dash.inventory.index') }}">{{ $isAr ? 'مسح' : 'Reset' }}</a>
</div>
        </form>

        <form method="post" action="{{ route('dash.inventory.bulk') }}" data-inventory-form>
            @csrf
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 18px 8px">
                <span class="field-help" data-inventory-count>{{ $isAr ? 'غيّر الأسعار أو الكميات المطلوبة ثم اضغط حفظ.' : 'Edit any prices or quantities then click save.' }}</span>
                <button class="btn btn-primary" type="submit">{{ $isAr ? 'حفظ التغييرات' : 'Save changes' }}</button>
            </div>

            <div class="product-group-list" data-server-page>
                @forelse($grouped as $productId => $items)
                    @php
                        $first = $items->first();
                        $varItems = $items->filter(fn ($r) => $r->id !== null);
                        $hasVars = $varItems->isNotEmpty();
                        $varCount = $varItems->count();
                        $totalQty = $hasVars ? (int) $varItems->sum('quantity') : 0;
                        $minPrice = $hasVars ? (float) $varItems->min('price') : 0;
                        $maxPrice = $hasVars ? (float) $varItems->max('price') : 0;
                        $cur = $first->currency_code ?? '';
                        $priceText = ! $hasVars ? '—' : ($minPrice === $maxPrice
                            ? number_format($minPrice, 2, '.', '').' '.$cur
                            : number_format($minPrice, 2, '.', '').' – '.number_format($maxPrice, 2, '.', '').' '.$cur);
                        $anyOut = $hasVars && $varItems->contains(fn ($r) => (int) $r->quantity <= 0);
                        $anyLow = $hasVars && $varItems->contains(fn ($r) => (int) $r->quantity > 0 && (int) $r->quantity <= 5);
                    @endphp

                    @if(!$hasVars)
                        <div class="product-group product-group-flat">
                            <div class="product-group-summary">
                                <div class="product-group-title">
                                    <strong>{{ $first->product_name }}</strong>
                                    <span class="field-help" dir="ltr">({{ $first->product_code }})</span>
                                </div>
                                <div class="product-group-meta">
                                    @if($isAdmin)
                                        <span class="field-help">{{ $first->vendor_name }}</span>
                                    @endif
                                    <span class="status-pill status-pill-warn">{{ $isAr ? 'بلا خيار' : 'No variation' }}</span>
                                    <a class="btn" href="{{ route('dash.variations.create', ['product_id' => $first->product_id]) }}">+ {{ $isAr ? 'إضافة سعر ومخزون' : 'Add price & stock' }}</a>
                                </div>
                            </div>
                        </div>
                    @else
                        <details class="product-group" @if($autoOpen) open @endif>
                            <summary class="product-group-summary">
                                <div class="product-group-title">
                                    <span class="product-group-caret" aria-hidden="true">▾</span>
                                    <strong>{{ $first->product_name }}</strong>
                                    <span class="field-help" dir="ltr">({{ $first->product_code }})</span>
                                </div>
                                <div class="product-group-meta">
                                    @if($isAdmin)
                                        <span class="field-help">{{ $first->vendor_name }}</span>
                                    @endif
                                    <span class="status-pill">{{ $varCount }} {{ $isAr ? ($varCount === 1 ? 'خيار' : 'خيارات') : ($varCount === 1 ? 'variation' : 'variations') }}</span>
                                    <span class="product-group-stat" dir="ltr">{{ $priceText }}</span>
                                    <span class="product-group-stat">{{ $isAr ? 'المجموع' : 'Total' }}: <strong dir="ltr">{{ $totalQty }}</strong></span>
                                    @if($anyOut)
                                        <span class="status-pill status-pill-danger">{{ $isAr ? 'نفد' : 'Out' }}</span>
                                    @elseif($anyLow)
                                        <span class="status-pill status-pill-warn">{{ $isAr ? 'منخفض' : 'Low' }}</span>
                                    @else
                                        <span class="status-pill">{{ $isAr ? 'متوفر' : 'In stock' }}</span>
                                    @endif
                                </div>
                            </summary>

                            <div class="table-wrap product-group-body">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>{{ $isAr ? 'الخيار' : 'Variation' }}</th>
                                            <th>{{ $isAr ? 'السعر' : 'Price' }}</th>
                                            <th>{{ $isAr ? 'الكمية' : 'Quantity' }}</th>
                                            <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($varItems as $row)
                                            @php
                                                $qty = (int) ($row->quantity ?? 0);
                                                $priceVal = number_format((float) $row->price, 2, '.', '');
                                                $opts = implode(' / ', $labelsByVar[$row->id] ?? []);
                                            @endphp
                                            <tr data-inventory-row>
                                                <td>{{ $opts !== '' ? $opts : ($isAr ? 'افتراضي' : 'Default') }}</td>
                                                <td dir="ltr">
                                                    <div class="price-cell">
                                                        <input class="input price-input" type="text" inputmode="decimal" data-number data-initial="{{ $priceVal }}" name="prices[{{ $row->id }}]" value="{{ $priceVal }}" aria-label="{{ $isAr ? 'السعر' : 'Price' }}">
                                                        <span class="field-help">{{ $row->currency_code }}</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="qty-stepper">
                                                        <button type="button" class="btn qty-btn" data-qty-step="-1" aria-label="-1">-</button>
                                                        <input class="input qty-input" type="text" inputmode="numeric" data-number data-initial="{{ $qty }}" name="quantities[{{ $row->id }}]" value="{{ $qty }}" aria-label="{{ $isAr ? 'الكمية' : 'Quantity' }}">
                                                        <button type="button" class="btn qty-btn" data-qty-step="1" aria-label="+1">+</button>
                                                    </div>
                                                </td>
                                                <td>
                                                    @if($qty <= 0)
                                                        <span class="status-pill status-pill-danger">{{ $isAr ? 'نفد' : 'Out' }}</span>
                                                    @elseif($qty <= 5)
                                                        <span class="status-pill status-pill-warn">{{ $isAr ? 'منخفض' : 'Low' }}</span>
                                                    @else
                                                        <span class="status-pill">{{ $isAr ? 'متوفر' : 'In stock' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                @empty
                    <p class="page-subtitle panel-body">{{ $isAr ? 'لا توجد نتائج مطابقة.' : 'No matching variations.' }}</p>
                @endforelse
            </div>
        </form>
        @include('layouts.pager', ['rows' => $rows])
    </section>
@endsection
