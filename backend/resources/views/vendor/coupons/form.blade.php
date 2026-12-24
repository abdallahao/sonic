@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل كوبون' : 'إضافة كوبون').' | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => $isEdit ? 'تعديل كوبون' : 'إضافة كوبون',
        'subtitle' => $isEdit
            ? 'حدّث بيانات الكوبون ونوعه وفترة صلاحيته.'
            : 'أنشئ كوبوناً جديداً واربطه بمتجر ونوع وفترة صلاحية.',
        'panel_title' => 'بيانات الكوبون',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الكوبونات',
        'code' => 'رمز الكوبون',
        'name' => 'اسم الكوبون',
        'description' => 'الوصف',
        'type' => 'النوع',
        'value' => 'القيمة',
        'minimum_total' => 'الحد الأدنى للطلب',
        'amount' => 'عدد مرات الاستخدام',
        'starting_date' => 'تاريخ البداية',
        'ended_date' => 'تاريخ الانتهاء',
        'vendor' => 'المتجر',
        'vendor_none' => 'لا توجد متاجر نشطة متاحة.',
        'status' => 'الحالة',
        'approval' => 'حالة الموافقة',
        'vendor_notice' => 'سيتم إرسال الكوبون للمراجعة من الإدارة بعد الحفظ.',
        'submit_create' => 'إنشاء الكوبون',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الكوبون',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
        'type_percentage' => 'نسبة مئوية',
        'type_free_shipping' => 'شحن مجاني',
    ] : [
        'title' => ($isEdit ? 'Edit coupon' : 'Add coupon').' | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => $isEdit ? 'Edit coupon' : 'Add coupon',
        'subtitle' => $isEdit
            ? 'Update the coupon details, type, and validity period.'
            : 'Create a new coupon and link it to a vendor, type, and validity period.',
        'panel_title' => 'Coupon details',
        'panel_subtitle' => 'All required fields are needed to complete the action.',
        'back' => 'Back to coupons',
        'code' => 'Coupon code',
        'name' => 'Coupon name',
        'description' => 'Description',
        'type' => 'Type',
        'value' => 'Value',
        'minimum_total' => 'Minimum total',
        'amount' => 'Usage cap',
        'starting_date' => 'Starting date',
        'ended_date' => 'Ending date',
        'vendor' => 'Vendor',
        'vendor_none' => 'No active vendors are available.',
        'status' => 'Status',
        'approval' => 'Approval status',
        'vendor_notice' => 'The coupon will be sent for admin review after saving.',
        'submit_create' => 'Create coupon',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the coupon',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'approval_pending' => 'Pending',
        'approval_approved' => 'Approved',
        'approval_rejected' => 'Rejected',
        'type_percentage' => 'Percentage',
        'type_free_shipping' => 'Free shipping',
    ];

    $typeLabel = fn (object $type): string => $t['type_'.$type->code] ?? $type->name;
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
        <a class="btn btn-sidebar" href="{{ route('dash.coupons.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="coupon-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="coupon-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.coupons.update', $coupon->id) : route('dash.coupons.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="code">{{ $t['code'] }}</label>
                    <input
                        id="code"
                        placeholder="SAVE15" name="code"
                        type="text"
                        dir="ltr"
                        value="{{ old('code', $coupon->code) }}"
                        required
                        maxlength="255"
                        class="input @error('code') is-invalid @enderror"
                        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: SAVE15' : 'Example: SAVE15' }}</small>
                    @error('code')
                        <p class="field-error" id="code-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'خصم الترحيب' : 'Welcome offer' }}" name="name"
                        type="text"
                        value="{{ old('name', $coupon->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: خصم الترحيب' : 'Example: Welcome offer' }}</small>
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
                        maxlength="5000"
                        class="input @error('description') is-invalid @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description', $coupon->description) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: وصف مختصر وواضح' : 'Example: A short description' }}</small>
                    @error('description')
                        <p class="field-error" id="description-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="type_id">{{ $t['type'] }}</label>
                    <select id="type_id" name="type_id" required class="input @error('type_id') is-invalid @enderror">
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected((string) old('type_id', $coupon->type_id) === (string) $type->id)>{{ $typeLabel($type) }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'اختر النوع المطابق لنشاطك أو لطريقة احتساب العرض.' : 'Choose the appropriate type for this entry.' }}</small>
                    @error('type_id')
                        <p class="field-error" id="type_id-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="value">{{ $t['value'] }}</label>
                    <input
                        id="value"
                        placeholder="15" name="value"
                        type="text" inputmode="decimal" data-number
                        data-step="0.01"
                        data-min="0"
                        dir="ltr"
                        value="{{ old('value', $coupon->value) }}"
                        required
                        class="input @error('value') is-invalid @enderror"
                        @error('value') aria-invalid="true" aria-describedby="value-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'اكتب 15 لخصم 15٪ عند اختيار النسبة، أو المبلغ للخصم الثابت.' : 'Enter 15 for 15% or an amount for a fixed discount.' }}</small>
                    @error('value')
                        <p class="field-error" id="value-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="minimum_total">{{ $t['minimum_total'] }}</label>
                    <input
                        id="minimum_total"
                        placeholder="50.00" name="minimum_total"
                        type="text" inputmode="decimal" data-number
                        data-step="0.01"
                        data-min="0"
                        dir="ltr"
                        value="{{ old('minimum_total', $coupon->minimum_total) }}"
                        required
                        class="input @error('minimum_total') is-invalid @enderror"
                        @error('minimum_total') aria-invalid="true" aria-describedby="minimum_total-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'أقل قيمة للمنتجات قبل التوصيل لتطبيق الخصم.' : 'Minimum merchandise total before delivery to qualify.' }}</small>
                    @error('minimum_total')
                        <p class="field-error" id="minimum_total-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="amount">{{ $t['amount'] }}</label>
                    <input
                        id="amount"
                        placeholder="100" name="amount"
                        type="text" inputmode="numeric" data-number
                        data-min="0"
                        dir="ltr"
                        value="{{ old('amount', $coupon->amount) }}"
                        required
                        class="input @error('amount') is-invalid @enderror"
                        @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'العدد الإجمالي المتاح للاستخدام.' : 'Total available uses.' }}</small>
                    @error('amount')
                        <p class="field-error" id="amount-error">{{ $message }}</p>
                    @enderror
                </div>
<div class="field">
<label for="max_uses_per_user">{{ $isAr ? 'الحد لكل مشترٍ (اختياري)' : 'Limit per buyer (optional)' }}</label>
<input type="text" inputmode="numeric" data-number data-min="1" placeholder="2" name="max_uses_per_user" id="max_uses_per_user" value="{{ old('max_uses_per_user',$coupon->max_uses_per_user ?? '') }}" aria-describedby="limit-error" aria-invalid="{{ $errors->has('max_uses_per_user') ? 'true' : 'false' }}">
                    <small class="field-help">{{ $isAr ? 'عدد مرات الاستخدام للعميل الواحد.' : 'Redemptions per customer.' }}</small>
<span id="limit-error" aria-live="polite">@error('max_uses_per_user'){{ $message }}@enderror</span>
<input type="hidden" name="is_public" value="0">
<label><input type="checkbox" name="is_public" value="1" @checked(old('is_public',$coupon->is_public ?? 1))> {{ $isAr ? 'إظهار الكوبون في القائمة' : 'List coupon publicly' }}</label>
</div>

                <div class="field">
                    <label for="starting_date">{{ $t['starting_date'] }}</label>
                    <input
                        id="starting_date"
                        name="starting_date"
                        type="date"
                        dir="ltr"
                        value="{{ old('starting_date', $coupon->starting_date) }}"
                        required
                        class="input @error('starting_date') is-invalid @enderror"
                        @error('starting_date') aria-invalid="true" aria-describedby="starting_date-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'أول يوم للسريان.' : 'First day of validity.' }}</small>
                    @error('starting_date')
                        <p class="field-error" id="starting_date-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="ended_date">{{ $t['ended_date'] }}</label>
                    <input
                        id="ended_date"
                        name="ended_date"
                        type="date"
                        dir="ltr"
                        value="{{ old('ended_date', $coupon->ended_date) }}"
                        required
                        class="input @error('ended_date') is-invalid @enderror"
                        @error('ended_date') aria-invalid="true" aria-describedby="ended_date-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'آخر يوم للسريان.' : 'Last day of validity.' }}</small>
                    @error('ended_date')
                        <p class="field-error" id="ended_date-error">{{ $message }}</p>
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
                        <p>{{ $vendorName ?? $t['none'] }}</p>
                        <p class="page-subtitle">{{ $t['vendor_notice'] }}</p>
                    </div>
                @endif

                <div class="field">
                    <label for="status">{{ $t['status'] }}</label>
                    <select id="status" name="status" required class="input @error('status') is-invalid @enderror">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected((string) old('status', $coupon->status) === (string) $status->value)>{{ $statusLabel($status) }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="field-error" id="status-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isAdmin)
                    <div class="field">
                        <label for="admin_status">{{ $t['approval'] }}</label>
                        <select id="admin_status" name="admin_status" required class="input @error('admin_status') is-invalid @enderror">
                            @foreach ($adminStatuses as $approval)
                                <option value="{{ $approval->id }}" @selected((string) old('admin_status', $coupon->admin_status) === (string) $approval->id)>{{ $approvalLabel($approval) }}</option>
                            @endforeach
                        </select>
                        @error('admin_status')
                            <p class="field-error" id="admin_status-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.coupons.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
