@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $none = '—';
    $typeLabels = $isAr ? [
        'products' => 'منتجات',
        'coupons' => 'كوبونات',
        'offers' => 'عروض',
        'ads' => 'إعلانات',
    ] : [
        'products' => 'Products',
        'coupons' => 'Coupons',
        'offers' => 'Offers',
        'ads' => 'Ads',
    ];
    $statusLabels = $isAr ? [
        'pending' => 'قيد المراجعة',
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
    ] : [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
    $activeLabel = $isAr ? 'مفعّل' : 'Active';
    $inactiveLabel = $isAr ? 'غير مفعّل' : 'Inactive';
    $t = $isAr ? [
        'title' => 'مراجعة الموافقة | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => 'مراجعة الموافقة',
        'subtitle' => 'راجع تفاصيل العنصر ثم اتخذ قرار الموافقة أو الرفض.',
        'panel_title' => 'تفاصيل العنصر',
        'panel_subtitle' => 'راجع البيانات قبل حفظ القرار.',
        'back' => 'العودة إلى الموافقات',
        'type' => 'النوع',
        'name' => 'الاسم',
        'code' => 'الكود',
        'description' => 'الوصف',
        'vendor' => 'المتجر',
        'category' => 'التصنيف',
        'currency' => 'العملة',
        'status' => 'الحالة',
        'status_active' => 'مفعّل',
        'amount' => 'المبلغ',
        'value' => 'القيمة',
        'minimum_total' => 'الحد الأدنى للطلب',
        'starting_date' => 'تاريخ البدء',
        'ended_date' => 'تاريخ الانتهاء',
        'approval_status' => 'حالة الموافقة الحالية',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
        'decision' => 'القرار',
        'decision_hint' => 'يجب اختيار قرار قبل الحفظ.',
        'select_decision' => 'اختر القرار',
        'approve' => 'موافقة',
        'reject' => 'رفض',
        'submit' => 'حفظ القرار',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ القرار',
    ] : [
        'title' => 'Review approval | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => 'Review approval',
        'subtitle' => 'Review the item details and then approve or reject it.',
        'panel_title' => 'Item details',
        'panel_subtitle' => 'Review the data before saving the decision.',
        'back' => 'Back to approvals',
        'type' => 'Type',
        'name' => 'Name',
        'code' => 'Code',
        'description' => 'Description',
        'vendor' => 'Vendor',
        'category' => 'Category',
        'currency' => 'Currency',
        'status' => 'Status',
        'status_active' => 'Active',
        'amount' => 'Amount',
        'value' => 'Value',
        'minimum_total' => 'Minimum total',
        'starting_date' => 'Start date',
        'ended_date' => 'End date',
        'approval_status' => 'Current approval status',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
        'decision' => 'Decision',
        'decision_hint' => 'A decision must be selected before saving.',
        'select_decision' => 'Select a decision',
        'approve' => 'Approve',
        'reject' => 'Reject',
        'submit' => 'Save decision',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the decision',
    ];
    $oldDecision = old('decision');
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ \App\Services\Panel\PanelTable::backUrl('approvals') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="approval-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="approval-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <div class="field">
                <p><strong>{{ $t['type'] }}:</strong> {{ $typeLabels[$type] ?? $type }}</p>
                <p><strong>{{ $t['name'] }}:</strong> {{ $approval->name ?? $none }}</p>
                @if (! empty($approval->code))
                    <p><strong>{{ $t['code'] }}:</strong> <span dir="ltr">{{ $approval->code }}</span></p>
                @endif
                <p><strong>{{ $t['description'] }}:</strong> {{ $approval->description ?? $none }}</p>
                <p><strong>{{ $t['vendor'] }}:</strong> {{ $approval->vendor_name ?? $none }}</p>
                @if (! empty($approval->category_name))
                    <p><strong>{{ $t['category'] }}:</strong> {{ $approval->category_name }}</p>
                @endif
                @if (! empty($approval->currency_code))
                    <p><strong>{{ $t['currency'] }}:</strong> <span dir="ltr">{{ $approval->currency_code }}</span></p>
                @endif
                @if ($approval->status_active !== null)
                    <p><strong>{{ $t['status_active'] }}:</strong> {{ $approval->status_active ? $activeLabel : $inactiveLabel }}</p>
                @endif
                @if (! empty($approval->status_name))
                    <p><strong>{{ $t['status'] }}:</strong> {{ $approval->status_name }}</p>
                @endif
                @if ($approval->amount !== null)
                    <p><strong>{{ $t['amount'] }}:</strong> <span dir="ltr">{{ $approval->amount }}</span></p>
                @endif
                @if ($approval->value !== null)
                    <p><strong>{{ $t['value'] }}:</strong> <span dir="ltr">{{ $approval->value }}</span></p>
                @endif
                @if ($approval->minimum_total !== null)
                    <p><strong>{{ $t['minimum_total'] }}:</strong> <span dir="ltr">{{ $approval->minimum_total }}</span></p>
                @endif
                @if (! empty($approval->starting_date))
                    <p><strong>{{ $t['starting_date'] }}:</strong> <span dir="ltr">{{ $approval->starting_date }}</span></p>
                @endif
                @if (! empty($approval->ended_date))
                    <p><strong>{{ $t['ended_date'] }}:</strong> <span dir="ltr">{{ $approval->ended_date }}</span></p>
                @endif
                <p><strong>{{ $t['approval_status'] }}:</strong>
                    <span class="status-pill">{{ $statusLabels[$currentStatus] ?? $none }}</span>
                </p>
                @if (! empty($approval->created_at))
                    <p><strong>{{ $t['created_at'] }}:</strong> <span dir="ltr">{{ $approval->created_at }}</span></p>
                @endif
                @if (! empty($approval->updated_at))
                    <p><strong>{{ $t['updated_at'] }}:</strong> <span dir="ltr">{{ $approval->updated_at }}</span></p>
                @endif
            </div>

            <form class="form-stack" method="POST" action="{{ route('dash.approvals.update', ['type' => $type, 'approval' => $approval->id]) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="record_hash" value="{{ $recordHash ?? '' }}">

                <div class="field">
                    <label for="decision">{{ $t['decision'] }}</label>
                    <select
                        id="decision"
                        name="decision"
                        required
                        class="input @error('decision') is-invalid @enderror"
                        @error('decision') aria-invalid="true" aria-describedby="decision-error" @enderror
                    >
                        <option value="">{{ $t['select_decision'] }}</option>
                        <option value="approve" @selected($oldDecision === 'approve')>{{ $t['approve'] }}</option>
                        <option value="reject" @selected($oldDecision === 'reject')>{{ $t['reject'] }}</option>
                    </select>
                    <small class="field-help">{{ $isAr ? 'راجع البيانات ثم اختر الاعتماد أو الرفض.' : 'Review the record before approving or rejecting.' }}</small>
                    <p class="page-subtitle">{{ $t['decision_hint'] }}</p>
                    @error('decision')
                        <p class="field-error" id="decision-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="row-actions">
                    <button type="submit" class="btn btn-primary">{{ $t['submit'] }}</button>
                    <a class="btn btn-sidebar" href="{{ \App\Services\Panel\PanelTable::backUrl('approvals') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
