@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isEdit = $branch->exists;
    $location = is_array($branch->location) ? $branch->location : [];
    $t = $isAr ? [
        'title' => ($isEdit ? 'تعديل فرع' : 'إضافة فرع').' | Sonic',
        'eyebrow' => $isAdmin ? 'إدارة المنصة' : 'لوحة التاجر',
        'heading' => $isEdit ? 'تعديل فرع' : 'إضافة فرع',
        'subtitle' => $isEdit
            ? 'حدّث بيانات الفرع وموقعه وساعات عمله.'
            : 'أنشئ فرعاً جديداً تابعاً لمتجرك.',
        'panel_title' => 'بيانات الفرع',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => 'العودة إلى الفروع',
        'company_name' => 'اسم الفرع',
        'description' => 'الوصف',
        'parent' => 'المتجر الأب',
        'parent_none' => 'اختر المتجر الأب',
        'owner' => 'حساب التاجر',
        'owner_none' => 'لا توجد حسابات تاجر متاحة.',
        'type' => 'النوع',
        'status' => 'الحالة',
        'location' => 'الموقع',
        'lat' => 'خط العرض',
        'lng' => 'خط الطول',
        'location_hint' => 'مثال: 31.9500 و 35.9100',
        'maximum_distance' => 'أقصى مسافة (كم)',
        'hours' => 'ساعات العمل',
        'starting_time' => 'وقت الافتتاح',
        'closing_time' => 'وقت الإغلاق',
        'submit_create' => 'إنشاء الفرع',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ الفرع',
        'type_restaurant' => 'مطعم',
        'type_grocery' => 'بقالة',
        'type_pharmacy' => 'صيدلية',
        'status_active' => 'نشط',
        'status_inactive' => 'غير نشط',
        'status_pending' => 'قيد المراجعة',
    ] : [
        'title' => ($isEdit ? 'Edit branch' : 'Add branch').' | Sonic',
        'eyebrow' => $isAdmin ? 'Platform management' : 'Vendor panel',
        'heading' => $isEdit ? 'Edit branch' : 'Add branch',
        'subtitle' => $isEdit
            ? 'Update the branch details, location, and working hours.'
            : 'Create a new branch under your vendor.',
        'panel_title' => 'Branch details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to branches',
        'company_name' => 'Branch name',
        'description' => 'Description',
        'parent' => 'Parent vendor',
        'parent_none' => 'Select parent vendor',
        'owner' => 'Vendor account',
        'owner_none' => 'No vendor accounts are available.',
        'type' => 'Type',
        'status' => 'Status',
        'location' => 'Location',
        'lat' => 'Latitude',
        'lng' => 'Longitude',
        'location_hint' => 'Example: 31.9500 and 35.9100',
        'maximum_distance' => 'Maximum distance (km)',
        'hours' => 'Working hours',
        'starting_time' => 'Opening time',
        'closing_time' => 'Closing time',
        'submit_create' => 'Create branch',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the branch',
        'type_restaurant' => 'Restaurant',
        'type_grocery' => 'Grocery',
        'type_pharmacy' => 'Pharmacy',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_pending' => 'Pending',
    ];

    $typeLabel = fn (object $type): string => $t['type_'.$type->code] ?? $type->name;
    $statusLabel = fn (object $status): string => $t['status_'.$status->code] ?? $status->name;
    $timeValue = fn (?string $time): string => $time === null ? '' : substr($time, 0, 5);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $t['subtitle'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.branches.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="branch-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="branch-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.branches.update', $branch) : route('dash.branches.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="company_name">{{ $t['company_name'] }}</label>
                    <input
                        id="company_name"
                        placeholder="{{ $isAr ? 'متجر الزيتون' : 'Olive Market' }}" name="company_name"
                        type="text"
                        value="{{ old('company_name', $branch->company_name) }}"
                        required
                        maxlength="255"
                        class="input @error('company_name') is-invalid @enderror"
                        @error('company_name') aria-invalid="true" aria-describedby="company_name-error" @enderror
                    >
                    <small class="field-help">{{ $isAr ? 'مثال: متجر الزيتون' : 'Example: Olive Market' }}</small>
                    @error('company_name')
                        <p class="field-error" id="company_name-error">{{ $message }}</p>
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
                    >{{ old('description', $branch->description) }}</textarea>
                    <small class="field-help">{{ $isAr ? 'مثال: وصف مختصر وواضح' : 'Example: A short description' }}</small>
                    @error('description')
                        <p class="field-error" id="description-error">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isAdmin)
                    <div class="field">
                        <label for="parent_id">{{ $t['parent'] }}</label>
                        <select id="parent_id" name="parent_id" required class="input @error('parent_id') is-invalid @enderror">
                            <option value="">{{ $t['parent_none'] }}</option>
                            @foreach ($parentOptions as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $currentParentId) === (string) $parent->id)>{{ $parent->company_name }}</option>
                            @endforeach
                        </select>
                    <small class="field-help">{{ $isAr ? 'اختر العنصر الأعلى في التسلسل إن وجد.' : 'Choose the parent record when applicable.' }}</small>
                        @error('parent_id')
                            <p class="field-error" id="parent_id-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="user_id">{{ $t['owner'] }}</label>
                        <select id="user_id" name="user_id" required class="input @error('user_id') is-invalid @enderror">
                            @if ($vendorAccounts->isEmpty())
                                <option value="">{{ $t['owner_none'] }}</option>
                            @endif
                            @foreach ($vendorAccounts as $account)
                                <option value="{{ $account->id }}" @selected((string) old('user_id', $currentUserId) === (string) $account->id)>
                                    {{ $account->full_name }} — {{ $account->mobile_no }}
                                </option>
                            @endforeach
                        </select>
                    <small class="field-help">{{ $isAr ? 'اختر الحساب الذي سيملك هذا السجل.' : 'Choose the account linked to this record.' }}</small>
                        @error('user_id')
                            <p class="field-error" id="user_id-error">{{ $message }}</p>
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
                @else
                    <div class="field">
                        <span>{{ $t['parent'] }}</span>
                        <p class="page-subtitle">{{ $parentName ?? '' }}</p>
                    </div>
                @endif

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
                        value="{{ old('location.lat', $location['lat'] ?? '') }}"
                        required
                        class="input @error('location.lat') is-invalid @enderror @error('lat') is-invalid @enderror"
                    >
                    <small class="field-help">{{ $isAr ? 'خط العرض بين ‎−90 و90.' : 'Latitude from −90 to 90.' }}</small>
                    @error('location.lat')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                    @error('lat')
                        <p class="field-error">{{ $message }}</p>
                    @enderror

                    <label for="location_lng">{{ $t['lng'] }}</label>
                    <input
                        id="location_lng"
                        placeholder="34.4668" name="location[lng]"
                        type="text" inputmode="decimal" data-number
                        data-step="any"
                        data-min="-180"
                        data-max="180"
                        dir="ltr"
                        value="{{ old('location.lng', $location['lng'] ?? '') }}"
                        required
                        class="input @error('location.lng') is-invalid @enderror @error('lng') is-invalid @enderror"
                    >
                    <small class="field-help">{{ $isAr ? 'خط الطول بين ‎−180 و180.' : 'Longitude from −180 to 180.' }}</small>
                    @error('location.lng')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                    @error('lng')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                    <p class="page-subtitle">{{ $t['location_hint'] }}</p>
                </fieldset>

                <div class="field">
                    <label for="maximum_distance">{{ $t['maximum_distance'] }}</label>
                    <input
                        id="maximum_distance"
                        placeholder="8.5" name="maximum_distance"
                        type="text" inputmode="decimal" data-number
                        data-step="0.01"
                        data-min="0"
                        dir="ltr"
                        value="{{ old('maximum_distance', $branch->maximum_distance) }}"
                        required
                        class="input @error('maximum_distance') is-invalid @enderror"
                    >
                    <small class="field-help">{{ $isAr ? 'أقصى مسافة للتوصيل بالكيلومترات.' : 'Delivery radius in kilometers.' }}</small>
                    @error('maximum_distance')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="field">
                    <legend>{{ $t['hours'] }}</legend>
                    <label for="starting_time">{{ $t['starting_time'] }}</label>
                    <input
                        id="starting_time"
                        name="starting_time"
                        type="time"
                        dir="ltr"
                        value="{{ old('starting_time', $timeValue($branch->starting_time)) }}"
                        required
                        class="input @error('starting_time') is-invalid @enderror"
                    >
                    <small class="field-help">{{ $isAr ? 'ساعة الفتح بالتوقيت المحلي، مثل 08:00.' : 'Local opening time, e.g. 08:00.' }}</small>
                    @error('starting_time')
                        <p class="field-error">{{ $message }}</p>
                    @enderror

                    <label for="closing_time">{{ $t['closing_time'] }}</label>
                    <input
                        id="closing_time"
                        name="closing_time"
                        type="time"
                        dir="ltr"
                        value="{{ old('closing_time', $timeValue($branch->closing_time)) }}"
                        required
                        class="input @error('closing_time') is-invalid @enderror"
                    >
                    <small class="field-help">{{ $isAr ? 'ساعة الإغلاق، مثل 22:00. يمكن أن تمتد الفترة بعد منتصف الليل.' : 'Closing time, e.g. 22:00. Overnight hours are supported.' }}</small>
                    @error('closing_time')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </fieldset>

                
                <div class="field">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $branch->is_primary ?? false))>
                        <span>{{ $isAr ? 'تعيين كفرع رئيسي للمتجر (اختياري)' : 'Set as primary branch for this vendor (optional)' }}</span>
                    </label>
                    <small class="field-help">{{ $isAr ? 'يمكن تعيين فرع رئيسي واحد فقط لكل متجر، ويُحدَّث تلقائياً عند الحفظ.' : 'Only one primary branch is kept per vendor and updated automatically on save.' }}</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                    <a class="btn btn-sidebar" href="{{ route('dash.branches.index') }}">{{ $t['cancel'] }}</a>
                </div>
            </form>
        </div>
    </section>
@endsection
