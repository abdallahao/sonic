@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل إعلان' : 'إضافة إعلان').' | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => $isEdit ? 'تعديل إعلان' : 'إضافة إعلان',
        'subtitle' => $isEdit
            ? 'حدّث بيانات الإعلان وفترة صلاحيته.'
            : 'أنشئ إعلاناً جديداً واربطه بمتجر وفترة صلاحية.',
        'panel_title' => 'بيانات الإعلان',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الإعلانات',
        'name' => 'اسم الإعلان',
        'description' => 'الوصف',
        'starting_date' => 'تاريخ البداية',
        'ended_date' => 'تاريخ الانتهاء',
        'vendor' => 'المتجر',
        'vendor_none' => 'لا توجد متاجر نشطة متاحة.',
        'status' => 'الحالة',
        'approval' => 'حالة الموافقة',
        'vendor_notice' => 'سيتم إرسال الإعلان للمراجعة من الإدارة بعد الحفظ.',
        'submit_create' => 'إنشاء الإعلان',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الإعلان',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'approval_pending' => 'قيد المراجعة',
        'approval_approved' => 'معتمد',
        'approval_rejected' => 'مرفوض',
    ] : [
        'title' => ($isEdit ? 'Edit ad' : 'Add ad').' | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => $isEdit ? 'Edit ad' : 'Add ad',
        'subtitle' => $isEdit
            ? 'Update the ad details and validity period.'
            : 'Create a new ad and link it to a vendor and validity period.',
        'panel_title' => 'Ad details',
        'panel_subtitle' => 'All required fields are needed to complete the action.',
        'back' => 'Back to ads',
        'name' => 'Ad name',
        'description' => 'Description',
        'starting_date' => 'Starting date',
        'ended_date' => 'Ending date',
        'vendor' => 'Vendor',
        'vendor_none' => 'No active vendors are available.',
        'status' => 'Status',
        'approval' => 'Approval status',
        'vendor_notice' => 'The ad will be sent for admin review after saving.',
        'submit_create' => 'Create ad',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the ad',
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
        <a class="btn btn-sidebar" href="{{ route('dash.ads.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="ad-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="ad-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.ads.update', $ad->id) : route('dash.ads.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="name">{{ $t['name'] }}</label>
                    <input
                        id="name"
                        placeholder="{{ $isAr ? 'خصومات اليوم' : 'Daily deals' }}" name="name"
                        type="text"
                        value="{{ old('name', $ad->name) }}"
                        required
                        maxlength="255"
                        class="input @error('name') is-invalid @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: خصومات اليوم' : 'Example: Daily deals' }}</small>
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
                    >{{ old('description', $ad->description) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: وصف مختصر وواضح' : 'Example: A short description' }}</small>
                    @error('description')
                        <p class="field-error" id="description-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="starting_date">{{ $t['starting_date'] }}</label>
                    <input
                        id="starting_date"
                        name="starting_date"
                        type="date"
                        dir="ltr"
                        value="{{ old('starting_date', $ad->starting_date) }}"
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
                        value="{{ old('ended_date', $ad->ended_date) }}"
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
                            <option value="{{ $status->value }}" @selected((string) old('status', $ad->status) === (string) $status->value)>{{ $statusLabel($status) }}</option>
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
                                <option value="{{ $approval->id }}" @selected((string) old('admin_status', $ad->admin_status) === (string) $approval->id)>{{ $approvalLabel($approval) }}</option>
                            @endforeach
                        </select>
                        @error('admin_status')
                            <p class="field-error" id="admin_status-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.ads.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
