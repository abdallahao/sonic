@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $product->exists;
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل منتج' : 'إضافة منتج').' | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => $isEdit ? 'تعديل منتج' : 'إضافة منتج',
        'subtitle' => $isEdit
            ? 'حدّث بيانات المنتج وتصنيفه وعملته.'
            : 'أنشئ منتجاً جديداً واربطه بتصنيف نشط وعملة.',
        'panel_title' => 'بيانات المنتج',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى المنتجات',
        'product_code' => 'رمز المنتج',
        'name' => 'اسم المنتج',
        'description' => 'الوصف',
        'category' => 'التصنيف',
        'category_none' => 'لا توجد تصنيفات نشطة متاحة.',
        'currency' => 'العملة',
        'currency_none' => 'لا توجد عملات متاحة.',
        'vendor' => 'المتجر',
        'vendor_none' => 'لا توجد متاجر نشطة متاحة.',
        'status' => 'الحالة',
        'approval' => 'حالة الموافقة',
        'vendor_notice' => 'سيتم إرسال المنتج للمراجعة من الإدارة بعد الحفظ.',
        'submit_create' => 'إنشاء المنتج',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ المنتج',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
    ] : [
        'title' => ($isEdit ? 'Edit product' : 'Add product').' | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => $isEdit ? 'Edit product' : 'Add product',
        'subtitle' => $isEdit
            ? 'Update the product details, category, and currency.'
            : 'Create a new product linked to an active category and currency.',
        'panel_title' => 'Product details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to products',
        'product_code' => 'Product code',
        'name' => 'Product name',
        'description' => 'Description',
        'category' => 'Category',
        'category_none' => 'No active categories are available.',
        'currency' => 'Currency',
        'currency_none' => 'No currencies are available.',
        'vendor' => 'Vendor',
        'vendor_none' => 'No active vendors are available.',
        'status' => 'Status',
        'approval' => 'Approval status',
        'vendor_notice' => 'The product will be sent for admin review after saving.',
        'submit_create' => 'Create product',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the product',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'approval_pending' => 'Pending',
        'approval_approved' => 'Approved',
        'approval_rejected' => 'Rejected',
    ];

    $statusLabel = fn (object $status): string => $t['status_'.$status->code] ?? $status->name;
    $approvalLabel = fn (object $status): string => $t['approval_'.$status->code] ?? $status->name;
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ \App\Services\Panel\PanelTable::backUrl('products') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="product-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="product-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('dash.products.update', $product) : route('dash.products.store') }}">
                @csrf
                @unless ($isEdit)
                    <div class="field">
                        <label for="initial_price">{{ $isAr ? 'سعر البيع' : 'Sale price' }}</label>
                        <input class="input" id="initial_price" placeholder="12.50" name="initial_price" type="text" inputmode="decimal" data-number data-min="0.01" data-step="0.01" value="{{ old('initial_price') }}" required>
                        <small class="field-help">{{ $isAr ? 'سعر الوحدة بعملة المنتج، حتى منزلتين عشريتين.' : 'Unit price in the product currency, up to two decimal places.' }}</small>
                    </div>
                    <div class="field">
                        <label for="initial_stock">{{ $isAr ? 'الكمية المتاحة' : 'Available stock' }}</label>
                        <input class="input" id="initial_stock" placeholder="25" name="initial_stock" type="text" inputmode="numeric" data-number data-min="0" data-step="1" value="{{ old('initial_stock', 0) }}" required>
                        <small class="field-help">{{ $isAr ? 'الكمية المتاحة. الصفر يعني نفاد المخزون.' : 'Available units. Zero means sold out.' }}</small>
                    </div>
                    <details class="inline-variants" data-variants-box>
                        <summary>{{ $isAr ? 'إضافة أسعار وخيارات متعددة لهذا المنتج (اختياري)' : 'Add multiple prices & variations (optional)' }}</summary>
                        <p class="field-help">{{ $isAr ? 'إذا أضفت صفوفًا هنا، سيتم إنشاؤها مع المنتج مباشرةً بدل السعر الواحد أعلاه.' : 'If you add rows here, they are created directly with the product.' }}</p>
                        <div data-variant-list></div>
                        <button type="button" class="btn" style="margin-block-start:10px" data-add-variant>+ {{ $isAr ? 'إضافة خيار' : 'Add variation' }}</button>
                    </details>
                @else
                    <div class="inline-variants" style="margin-block-end:14px">
                        <p class="field-help" style="margin:0 0 8px">{{ $isAr ? 'لإدارة أسعار وخيارات هذا المنتج أو تعديل كمياته بسرعة:' : 'Manage this product variations or adjust quantities quickly:' }}</p>
                        <div style="display:flex;flex-wrap:wrap;gap:8px">
                            <a class="btn" href="{{ route('dash.inventory.index', ['q' => $product->product_code]) }}">{{ $isAr ? 'المخزون السريع' : 'Quick inventory' }}</a>
                            <a class="btn" href="{{ route('dash.variations.index') }}">{{ $isAr ? 'كل الخيارات' : 'All variations' }}</a>
                        </div>
                    </div>
                @endunless
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="product_code">{{ $t['product_code'] }}</label>
                    <input
                        id="product_code"
                        placeholder="MZAJ-0001" name="product_code"
                        type="text"
                        dir="ltr"
                        value="{{ old('product_code', $product->product_code) }}"
                        @if ($isEdit) required @endif
                        maxlength="255"
                        class="input @error('product_code') is-invalid @enderror"
                        @error('product_code') aria-invalid="true" aria-describedby="product_code-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'اختياري عند الإضافة: اتركه فارغاً ليتم التوليد تلقائياً ببادئة المتجر (مثل MZAJ-0001).' : 'Optional on create: leave blank to auto-generate using the vendor prefix (e.g. MZAJ-0001).' }}</small>
                    @error('product_code')
                        <p class="field-error" id="product_code-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'قهوة عربية' : 'Arabic coffee' }}" name="name" autocomplete="off"
                        type="text"
                        value="{{ old('name', $product->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: قهوة عربية' : 'Example: Arabic coffee' }}</small>
                    @error('name')
                        <p class="field-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="description">{{ $t['description'] }}</label>
                    <textarea
                        id="description"
                        placeholder="{{ $isAr ? 'وصف مختصر وواضح' : 'A short description' }}" name="description"
                        rows="4"
                        required
                        maxlength="5000"
                        class="input @error('description') is-invalid @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description', $product->description) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: وصف مختصر وواضح' : 'Example: A short description' }}</small>
                    @error('description')
                        <p class="field-error" id="description-error">{{ $message }}</p>
                    @enderror
                </div>

                
                <div class="field">
                    <label for="image">{{ $isAr ? 'صورة المنتج (اختيارية)' : 'Product image (optional)' }}</label>
                    <input
                        id="image"
                        @disabled(!app()->bound(\App\Contracts\ImageStorage::class) || !function_exists('imagewebp'))
                        name="image"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        data-image-preview="product-image-preview"
                        class="input @error('image') is-invalid @enderror"
                    >
                    @if (!app()->bound(\App\Contracts\ImageStorage::class) || !function_exists('imagewebp'))
                        <small class="field-help">{{ $isAr ? 'رفع الصور غير متاح حالياً.' : 'Image uploads are currently unavailable.' }}</small>
                    @else
                        <small class="field-help">{{ $isAr ? 'PNG أو JPG أو WEBP بحد أقصى 5 ميجابايت.' : 'PNG, JPG, or WEBP up to 5 MB.' }}</small>
                    @endif
                    <img id="product-image-preview" alt="" hidden style="margin-block-start: 8px; max-width: 180px; max-height: 180px; border-radius: 10px; object-fit: cover; border: 1px solid var(--border-strong);">
                    @error('image')
                        <p class="field-error" id="image-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><label for="category_id">{{ $t['category'] }}</label>@if(Route::has('dash.storeCategories'))<a href="{{ route('dash.storeCategories') }}" style="font-size:.85rem">+ {{ $isAr ? 'إضافة تصنيف' : 'Add category' }}</a>@endif</div>
                    <select id="category_id" name="category_id" required class="input @error('category_id') is-invalid @enderror">
                        @if ($categories->isEmpty())
                            <option value="">{{ $t['category_none'] }}</option>
                        @endif
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="field-error" id="category_id-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="currency_id">{{ $t['currency'] }}</label>
                    <select id="currency_id" name="currency_id" required class="input @error('currency_id') is-invalid @enderror">
                        @if ($currencies->isEmpty())
                            <option value="">{{ $t['currency_none'] }}</option>
                        @endif
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency->id }}" @selected((string) old('currency_id', $product->currency_id) === (string) $currency->id)>{{ $currency->code }} — {{ $currency->name }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'تُستخدم هذه العملة لكل خيارات المنتج.' : 'Used for all variations of this product.' }}</small>
                    @error('currency_id')
                        <p class="field-error" id="currency_id-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isAdmin)
                    <div class="field">
                        <label for="vendor_id">{{ $t['vendor'] }}</label>
                        <select id="vendor_id" name="vendor_id" required class="input @error('vendor_id') is-invalid @enderror">
                            @if ($vendors->isEmpty())
                                <option value="">{{ $t['vendor_none'] }}</option>
                            @endif
                            @foreach ($vendors as $vendor)
                                <option value="{{ $vendor->id }}" @selected((string) old('vendor_id', $currentVendorId) === (string) $vendor->id)>{{ $vendor->company_name }}</option>
                            @endforeach
                        </select>
                        @error('vendor_id')
                            <p class="field-error" id="vendor_id-error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="field">
                        <span>{{ $t['vendor'] }}</span>
                        <p>{{ $vendorName ?? $product->vendor?->company_name }}</p>
                        <p class="page-subtitle">{{ $t['vendor_notice'] }}</p>
                    </div>
                @endif

                <div class="field">
                    <label for="status_id">{{ $t['status'] }}</label>
                    <select id="status_id" name="status_id" required class="input @error('status_id') is-invalid @enderror">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected((string) old('status_id', $currentStatusId) === (string) $status->id)>{{ $statusLabel($status) }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'حدد حالة السجل عند الحفظ.' : 'Select its status after saving.' }}</small>
                    @error('status_id')
                        <p class="field-error" id="status_id-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isAdmin)
                    <div class="field">
                        <label for="admin_status">{{ $t['approval'] }}</label>
                        <select id="admin_status" name="admin_status" required class="input @error('admin_status') is-invalid @enderror">
                            @foreach ($adminStatuses as $approval)
                                <option value="{{ $approval->id }}" @selected((string) old('admin_status', $currentAdminStatusId) === (string) $approval->id)>{{ $approvalLabel($approval) }}</option>
                            @endforeach
                        </select>
                        @error('admin_status')
                            <p class="field-error" id="admin_status-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ \App\Services\Panel\PanelTable::backUrl('products') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
