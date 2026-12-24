@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $driver->exists;
    $location = is_array($driver->location) ? $driver->location : [];
    $licenseDate = $driver->driving_license_ended !== null
        ? substr((string) $driver->driving_license_ended, 0, 10)
        : '';
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل سائق' : 'إضافة سائق').' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isEdit ? 'تعديل سائق' : 'إضافة سائق',
        'subtitle' => $isEdit
            ? 'حدّث بيانات السائق وحالته وموقعه ورخصته.'
            : 'أنشئ سائقاً جديداً واربطه بحساب يحمل دور السائق.',
        'panel_title' => 'بيانات السائق',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى السائقين',
        'account' => 'حساب السائق',
        'account_hint' => 'الحسابات التي تحمل دور السائق فقط وغير المرتبطة بسائق آخر.',
        'account_none' => 'لا توجد حسابات سائق متاحة.',
        'license_no' => 'رقم رخصة القيادة',
        'license_ended' => 'تاريخ انتهاء الرخصة',
        'type' => 'النوع',
        'status' => 'الحالة',
        'location' => 'الموقع',
        'lat' => 'خط العرض',
        'lng' => 'خط الطول',
        'location_hint' => 'مثال: 31.9500 و 35.9100',
        'submit_create' => 'إنشاء السائق',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ السائق',
        'type_car' => 'سيارة',
        'type_motorcycle' => 'دراجة نارية',
        'type_bicycle' => 'دراجة هوائية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_suspended' => 'موقوف',
    ] : [
        'title' => ($isEdit ? 'Edit driver' : 'Add driver').' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isEdit ? 'Edit driver' : 'Add driver',
        'subtitle' => $isEdit
            ? 'Update the driver details, status, location, and license.'
            : 'Create a new driver and link them to an account holding the Driver role.',
        'panel_title' => 'Driver details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to drivers',
        'account' => 'Driver account',
        'account_hint' => 'Only accounts holding the Driver role and not linked to another driver are listed.',
        'account_none' => 'No driver accounts are available.',
        'license_no' => 'Driving license number',
        'license_ended' => 'License expiry date',
        'type' => 'Type',
        'status' => 'Status',
        'location' => 'Location',
        'lat' => 'Latitude',
        'lng' => 'Longitude',
        'location_hint' => 'Example: 31.9500 and 35.9100',
        'submit_create' => 'Create driver',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the driver',
        'type_car' => 'Car',
        'type_motorcycle' => 'Motorcycle',
        'type_bicycle' => 'Bicycle',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_suspended' => 'Suspended',
    ];

    $typeLabel = fn (object $type): string => $t['type_'.$type->code] ?? $type->name;
    $statusLabel = fn (object $status): string => $t['status_'.$status->code] ?? $status->name;
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.drivers.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="driver-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="driver-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.drivers.update', $driver) : route('dash.drivers.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="user_id">{{ $t['account'] }}</label>
                    <select id="user_id" name="user_id" required class="input @error('user_id') is-invalid @enderror">
                        @if ($driverAccounts->isEmpty())
                            <option value="">{{ $t['account_none'] }}</option>
                        @endif
                        @foreach ($driverAccounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('user_id', $currentUserId) === (string) $account->id)>
                                {{ $account->full_name }} — {{ $account->mobile_no }}
                            </option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'اختر الحساب الذي سيملك هذا السجل.' : 'Choose the account linked to this record.' }}</small>
                    <p class="page-subtitle">{{ $t['account_hint'] }}</p>
                    @error('user_id')
                        <p class="field-error" id="user_id-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="driving_license_no">{{ $t['license_no'] }}</label>
                    <input
                        id="driving_license_no"
                        placeholder="DL-123456" name="driving_license_no"
                        type="text"
                        value="{{ old('driving_license_no', $driver->driving_license_no) }}"
                        required
                        maxlength="255"
                        dir="ltr"
                        class="input @error('driving_license_no') is-invalid @enderror"
                        @error('driving_license_no') aria-invalid="true" aria-describedby="driving_license_no-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: DL-123456' : 'Example: DL-123456' }}</small>
                    @error('driving_license_no')
                        <p class="field-error" id="driving_license_no-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="driving_license_ended">{{ $t['license_ended'] }}</label>
                    <input
                        id="driving_license_ended"
                        name="driving_license_ended"
                        type="date"
                        dir="ltr"
                        value="{{ old('driving_license_ended', $licenseDate) }}"
                        required
                        class="input @error('driving_license_ended') is-invalid @enderror"
                        @error('driving_license_ended') aria-invalid="true" aria-describedby="driving_license_ended-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'تاريخ انتهاء صلاحية رخصة السائق.' : 'Driver license expiration date.' }}</small>
                    @error('driving_license_ended')
                        <p class="field-error" id="driving_license_ended-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="type_id">{{ $t['type'] }}</label>
                    <select id="type_id" name="type_id" required class="input @error('type_id') is-invalid @enderror">
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected((string) old('type_id', $currentTypeId) === (string) $type->id)>{{ $typeLabel($type) }}</option>
                        @endforeach
                    </select>
                    <small class="field-help">{{ $isAr ? 'اختر النوع المطابق لنشاطك أو لطريقة احتساب العرض.' : 'Choose the appropriate type for this entry.' }}</small>
                    @error('type_id')
                        <p class="field-error" id="type_id-error">{{ $message }}</p>
                    @enderror
                </div>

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

                <fieldset class="field">
                    <legend>{{ $t['location'] }}</legend>
                    <label for="location_lat">{{ $t['lat'] }}</label>
                    <input
                        id="location_lat"
                        placeholder="31.5017" name="location[lat]"
                        type="text" inputmode="decimal" data-number
                        data-step="any"
                        data-min="-90"
                        data-max="90"
                        dir="ltr"
                        value="{{ old('location.lat', old('lat', $location['lat'] ?? '')) }}"
                        required
                        class="input @error('lat') is-invalid @enderror"
                        @error('lat') aria-invalid="true" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'خط العرض بين ‎−90 و90.' : 'Latitude from −90 to 90.' }}</small>
                    <label for="location_lng">{{ $t['lng'] }}</label>
                    <input
                        id="location_lng"
                        placeholder="34.4668" name="location[lng]"
                        type="text" inputmode="decimal" data-number
                        data-step="any"
                        data-min="-180"
                        data-max="180"
                        dir="ltr"
                        value="{{ old('location.lng', old('lng', $location['lng'] ?? '')) }}"
                        required
                        class="input @error('lng') is-invalid @enderror"
                        @error('lng') aria-invalid="true" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'خط الطول بين ‎−180 و180.' : 'Longitude from −180 to 180.' }}</small>
                    <p class="page-subtitle">{{ $t['location_hint'] }}</p>
                    @error('lat')
                        <p class="field-error" id="lat-error">{{ $message }}</p>
                    @enderror
                    @error('lng')
                        <p class="field-error" id="lng-error">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.drivers.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
