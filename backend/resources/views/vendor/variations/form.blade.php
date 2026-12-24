@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $variation->exists;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل خيار' : 'إدارة وإضافة الخيارات').' | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => $isEdit ? 'تعديل خيار' : 'إدارة وإضافة الخيارات',
        'subtitle' => $isEdit
            ? 'حدّث المنتج والسعر والمخزون وقيم الخصائص.'
            : 'اختر المنتج مرة واحدة، عدّل الخيارات الحالية أو أضف أكثر من خيار واحفظهم جميعاً دفعة واحدة.',
        'panel_title' => $isEdit ? 'بيانات الخيار' : 'خيارات المنتج',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الخيارات',
        'product' => 'المنتج',
        'product_none' => 'لا توجد منتجات متاحة.',
        'price' => 'السعر',
        'stock' => 'المخزون',
        'attributes' => 'الخصائص',
        'attributes_none' => 'لا توجد خصائص مرتبطة بتصنيف هذا المنتج.',
        'attribute_none' => '—',
        'add_row' => 'إضافة خيار آخر',
        'remove_row' => 'حذف الصف',
        'existing_badge' => 'موجود',
        'new_badge' => 'جديد',
        'actions' => 'إجراء',
        'submit_create' => 'حفظ جميع الخيارات',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الخيار',
    ] : [
        'title' => ($isEdit ? 'Edit variation' : 'Add & manage variations').' | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => $isEdit ? 'Edit variation' : 'Add & manage variations',
        'subtitle' => $isEdit
            ? 'Update the product, price, stock, and attribute values.'
            : 'Pick the product once, edit existing variations or add multiple rows and save them all in one click.',
        'panel_title' => $isEdit ? 'Variation details' : 'Product variations',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to variations',
        'product' => 'Product',
        'product_none' => 'No products are available.',
        'price' => 'Price',
        'stock' => 'Stock',
        'attributes' => 'Attributes',
        'attributes_none' => 'No attributes are mapped to this product category.',
        'attribute_none' => '—',
        'add_row' => 'Add another row',
        'remove_row' => 'Remove',
        'existing_badge' => 'Existing',
        'new_badge' => 'New',
        'actions' => 'Action',
        'submit_create' => 'Save all variations',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the variation',
    ];

    $formUrl = $isEdit ? route('dash.variations.edit', $variation) : route('dash.variations.create');

    $batchRows = [];
    if (! $isEdit) {
        $oldRows = old('rows');
        if (is_array($oldRows) && $oldRows !== []) {
            $batchRows = array_values($oldRows);
        } elseif (! empty($existingVariations)) {
            $batchRows = $existingVariations;
        } else {
            $batchRows = [['id' => '', 'price' => '', 'quantity' => '0', 'attributes' => []]];
        }
    }
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.variations.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="variation-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="variation-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.variations.update', $variation) : route('dash.variations.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="product_id">{{ $t['product'] }}</label>
                    <select
                        id="product_id"
                        name="product_id"
                        required
                        class="input @error('product_id') is-invalid @enderror"
                        onchange="window.location.href='{{ $formUrl }}?product_id=' + encodeURIComponent(this.value);"
                    >
                        @if ($products->isEmpty())
                            <option value="">{{ $t['product_none'] }}</option>
                        @endif
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id', $selectedProductId) === (string) $product->id)>{{ $product->product_code }} — {{ $product->name }}</option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="field-error" id="product_id-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isEdit)
                    <div class="field">
                        <label for="price">{{ $t['price'] }}</label>
                        <input
                            id="price"
                            placeholder="12.50" name="price"
                            type="text" inputmode="decimal" data-number
                            data-step="0.01"
                            data-min="0.01"
                            dir="ltr"
                            value="{{ old('price', $variation->price) }}"
                            required
                            class="input @error('price') is-invalid @enderror"
                            @error('price') aria-invalid="true" aria-describedby="price-error" @enderror
                        >
                        <small class="field-help">{{ $isAr ? 'سعر الوحدة بعملة المنتج، حتى منزلتين عشريتين.' : 'Unit price in the product currency, up to two decimal places.' }}</small>
                        @error('price')
                            <p class="field-error" id="price-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="quantity">{{ $t['stock'] }}</label>
                        <input
                            id="quantity"
                            placeholder="25" name="quantity"
                            type="text" inputmode="numeric" data-number
                            data-step="1"
                            data-min="0"
                            dir="ltr"
                            value="{{ old('quantity', $variation->quantity) }}"
                            required
                            class="input @error('quantity') is-invalid @enderror"
                            @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror
                        >
                        <small class="field-help">{{ $isAr ? 'الكمية المتاحة. الصفر يعني نفاد المخزون.' : 'Available units. Zero means sold out.' }}</small>
                        @error('quantity')
                            <p class="field-error" id="quantity-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <span>{{ $t['attributes'] }}</span>
                        @if ($attributeTypes->isEmpty())
                            <p class="page-subtitle">{{ $t['attributes_none'] }}</p>
                        @else
                            @foreach ($attributeTypes as $type)
                                <div class="field">
                                    <label for="attributes_{{ $type->id }}">{{ $type->name }}</label>
                                    <select
                                        id="attributes_{{ $type->id }}"
                                        name="attributes[{{ $type->id }}]"
                                        class="input @error('attributes') is-invalid @enderror"
                                    >
                                        <option value="">{{ $t['attribute_none'] }}</option>
                                        @foreach ($valuesByType->get($type->id, collect()) as $value)
                                            <option value="{{ $value->id }}" @selected((string) old('attributes.'.$type->id, $currentAttributes[$type->id] ?? '') === (string) $value->id)>{{ $value->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        @endif
                        @error('attributes')
                            <p class="field-error" id="attributes-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="field" data-variation-batch data-next-index="{{ count($batchRows) }}">
                        <div class="checkbox-group-head">
                            <span>{{ $t['panel_title'] }}</span>
                            <button type="button" class="btn" data-add-variation-row>+ {{ $t['add_row'] }}</button>
                        </div>

                        @if ($attributeTypes->isEmpty())
                            <p class="page-subtitle">{{ $t['attributes_none'] }}</p>
                        @endif

                        <div class="table-wrap">
                            <table class="data-table variation-batch-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        @foreach ($attributeTypes as $type)
                                            <th>{{ $type->name }}</th>
                                        @endforeach
                                        <th>{{ $t['price'] }}</th>
                                        <th>{{ $t['stock'] }}</th>
                                        <th>{{ $t['actions'] }}</th>
                                    </tr>
                                </thead>
                                <tbody data-variation-rows>
                                    @foreach ($batchRows as $idx => $row)
                                        @php
                                            $rowId = $row['id'] ?? '';
                                            $rowAttrs = is_array($row['attributes'] ?? null) ? $row['attributes'] : [];
                                            $isExisting = $rowId !== '' && $rowId !== null;
                                        @endphp
                                        <tr data-variation-row>
                                            <td>
                                                @if ($isExisting)
                                                    <input type="hidden" name="rows[{{ $idx }}][id]" value="{{ $rowId }}">
                                                    <span class="status-pill">{{ $t['existing_badge'] }}</span>
                                                @else
                                                    <span class="status-pill status-pill-warn">{{ $t['new_badge'] }}</span>
                                                @endif
                                            </td>
                                            @foreach ($attributeTypes as $type)
                                                <td>
                                                    <select name="rows[{{ $idx }}][attributes][{{ $type->id }}]" class="input">
                                                        <option value="">{{ $t['attribute_none'] }}</option>
                                                        @foreach ($valuesByType->get($type->id, collect()) as $value)
                                                            <option value="{{ $value->id }}" @selected((string) ($rowAttrs[$type->id] ?? '') === (string) $value->id)>{{ $value->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            @endforeach
                                            <td dir="ltr">
                                                <input
                                                    name="rows[{{ $idx }}][price]"
                                                    type="text" inputmode="decimal" data-number
                                                    placeholder="12.50"
                                                    value="{{ $row['price'] ?? '' }}"
                                                    required
                                                    class="input price-input"
                                                    aria-label="{{ $t['price'] }}"
                                                >
                                            </td>
                                            <td>
                                                <input
                                                    name="rows[{{ $idx }}][quantity]"
                                                    type="text" inputmode="numeric" data-number
                                                    placeholder="0"
                                                    value="{{ $row['quantity'] ?? '0' }}"
                                                    required
                                                    class="input qty-input"
                                                    aria-label="{{ $t['stock'] }}"
                                                >
                                            </td>
                                            <td>
                                                @if (! $isExisting)
                                                    <button type="button" class="btn" data-remove-variation-row>{{ $t['remove_row'] }}</button>
                                                @else
                                                    <span class="field-help">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <template data-variation-row-template>
                            <tr data-variation-row>
                                <td><span class="status-pill status-pill-warn">{{ $t['new_badge'] }}</span></td>
                                @foreach ($attributeTypes as $type)
                                    <td>
                                        <select name="rows[__INDEX__][attributes][{{ $type->id }}]" class="input">
                                            <option value="">{{ $t['attribute_none'] }}</option>
                                            @foreach ($valuesByType->get($type->id, collect()) as $value)
                                                <option value="{{ $value->id }}">{{ $value->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endforeach
                                <td dir="ltr">
                                    <input
                                        name="rows[__INDEX__][price]"
                                        type="text" inputmode="decimal" data-number
                                        placeholder="12.50"
                                        required
                                        class="input price-input"
                                        aria-label="{{ $t['price'] }}"
                                    >
                                </td>
                                <td>
                                    <input
                                        name="rows[__INDEX__][quantity]"
                                        type="text" inputmode="numeric" data-number
                                        placeholder="0"
                                        value="0"
                                        required
                                        class="input qty-input"
                                        aria-label="{{ $t['stock'] }}"
                                    >
                                </td>
                                <td>
                                    <button type="button" class="btn" data-remove-variation-row>{{ $t['remove_row'] }}</button>
                                </td>
                            </tr>
                        </template>
                    </div>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.variations.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
