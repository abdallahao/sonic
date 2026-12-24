@extends('layouts.dashboard')

@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $isGroupMode = $mode === 'group';
    $isEdit = $isGroupMode ? $group->id !== null : $permission->exists;
    $isBuiltin = ! $isGroupMode && $isEdit && in_array($permission->name, $builtinPermissions, true);
    $t = $isAr ? [
        'title' => ($isGroupMode
            ? ($isEdit ? 'تعديل مجموعة صلاحيات' : 'إضافة مجموعة صلاحيات')
            : ($isEdit ? 'تعديل صلاحية' : 'إضافة صلاحية')).' | Sonic',
        'eyebrow' => 'إدارة المنصة',
        'heading' => $isGroupMode
            ? ($isEdit ? 'تعديل مجموعة صلاحيات' : 'إضافة مجموعة صلاحيات')
            : ($isEdit ? 'تعديل صلاحية' : 'إضافة صلاحية'),
        'subtitle_permission' => $isEdit
            ? 'حدّث صلاحية حارس الويب ومجموعتها. الصلاحيات المدمجة محمية ولا يمكن إعادة تسميتها.'
            : 'أنشئ صلاحية جديدة على حارس الويب واختر مجموعتها.',
        'subtitle_group' => $isEdit
            ? 'حدّث بيانات مجموعة الصلاحيات وموقعها في الهرم.'
            : 'أنشئ مجموعة صلاحيات جديدة وحدد مجموعتها الأب.',
        'panel_title' => $isGroupMode ? 'بيانات المجموعة' : 'بيانات الصلاحية',
        'panel_subtitle' => 'جميع الحقول المطلوبة ضرورية لإتمام العملية.',
        'back' => $isGroupMode ? 'العودة إلى الصلاحيات' : 'العودة إلى الصلاحيات',
        'name' => 'اسم الصلاحية',
        'name_hint' => 'مثال: reports.view',
        'name_locked' => 'الصلاحية المدمجة محمية ولا يمكن إعادة تسميتها.',
        'label' => 'التسمية',
        'label_hint' => 'اختيارية',
        'group_parent' => 'المجموعة',
        'group_none' => 'بدون مجموعة',
        'name_ar' => 'الاسم بالعربية',
        'name_en' => 'الاسم بالإنجليزية',
        'parent' => 'المجموعة الأب',
        'parent_none' => 'بدون مجموعة أب (جذرية)',
        'order_no' => 'الترتيب',
        'order_hint' => 'رقم أصغر يظهر أولاً.',
        'submit_create' => $isGroupMode ? 'إنشاء المجموعة' : 'إنشاء الصلاحية',
        'submit_edit' => 'حفظ التعديلات',
        'cancel' => 'إلغاء',
        'error_title' => 'تعذر حفظ البيانات',
    ] : [
        'title' => ($isGroupMode
            ? ($isEdit ? 'Edit permission group' : 'Add permission group')
            : ($isEdit ? 'Edit permission' : 'Add permission')).' | Sonic',
        'eyebrow' => 'Platform management',
        'heading' => $isGroupMode
            ? ($isEdit ? 'Edit permission group' : 'Add permission group')
            : ($isEdit ? 'Edit permission' : 'Add permission'),
        'subtitle_permission' => $isEdit
            ? 'Update the web-guard permission and its group. Built-in permissions are protected and cannot be renamed.'
            : 'Create a new web-guard permission and choose its group.',
        'subtitle_group' => $isEdit
            ? 'Update the permission group details and its place in the hierarchy.'
            : 'Create a new permission group and choose its parent group.',
        'panel_title' => $isGroupMode ? 'Group details' : 'Permission details',
        'panel_subtitle' => 'All required fields must be filled to complete the action.',
        'back' => 'Back to permissions',
        'name' => 'Permission name',
        'name_hint' => 'Example: reports.view',
        'name_locked' => 'This built-in permission is protected and cannot be renamed.',
        'label' => 'Label',
        'label_hint' => 'Optional',
        'group_parent' => 'Group',
        'group_none' => 'No group',
        'name_ar' => 'Arabic name',
        'name_en' => 'English name',
        'parent' => 'Parent group',
        'parent_none' => 'No parent (root)',
        'order_no' => 'Order',
        'order_hint' => 'A smaller number appears first.',
        'submit_create' => $isGroupMode ? 'Create group' : 'Create permission',
        'submit_edit' => 'Save changes',
        'cancel' => 'Cancel',
        'error_title' => 'Could not save the data',
    ];
    $selectedGroup = old('group_id', $permission?->group_id);
    $selectedParent = old('parent_id', $group?->parent_id);
@endphp

@section('title', $t['title'])

@section('content')
    <header class="page-head">
        <div>
            <p class="eyebrow">{{ $t['eyebrow'] }}</p>
            <h1>{{ $t['heading'] }}</h1>
            <p class="page-subtitle">{{ $isGroupMode ? $t['subtitle_group'] : $t['subtitle_permission'] }}</p>
        </div>
        <a class="btn btn-sidebar" href="{{ route('dash.permissions.index') }}">@include('layouts.icon', ['icon'=>'arrow-left']) {{ $t['back'] }}</a>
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

    <section class="panel" aria-labelledby="permission-form-panel-title">
        <header class="panel-head">
            <div>
                <h2 id="permission-form-panel-title">{{ $t['panel_title'] }}</h2>
                <p>{{ $t['panel_subtitle'] }}</p>
            </div>
        </header>

        <div class="panel-body">
            @if ($isGroupMode)
                <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.permissions.groups.update', $group->id) : route('dash.permissions.groups.store') }}">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="name_ar">{{ $t['name_ar'] }}</label>
                        <input
                            id="name_ar"
                            placeholder="إدارة الطلبات" name="name_ar"
                            type="text"
                            dir="rtl"
                            value="{{ old('name_ar', $group->name_ar) }}"
                            required
                            maxlength="255"
                            class="input @error('name_ar') is-invalid @enderror"
                            @error('name_ar') aria-invalid="true" aria-describedby="name_ar-error" @enderror
                        >
                        @error('name_ar')
                            <p class="field-error" id="name_ar-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="name_en">{{ $t['name_en'] }}</label>
                        <input
                            id="name_en"
                            placeholder="Order management" name="name_en"
                            type="text"
                            dir="ltr"
                            value="{{ old('name_en', $group->name_en) }}"
                            required
                            maxlength="255"
                            class="input @error('name_en') is-invalid @enderror"
                            @error('name_en') aria-invalid="true" aria-describedby="name_en-error" @enderror
                        >
                        @error('name_en')
                            <p class="field-error" id="name_en-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="parent_id">{{ $t['parent'] }}</label>
                        <select id="parent_id" name="parent_id" class="input @error('parent_id') is-invalid @enderror" @error('parent_id') aria-invalid="true" aria-describedby="parent_id-error" @enderror>
                            <option value="">{{ $t['parent_none'] }}</option>
                            @foreach ($parentOptions as $option)
                                <option value="{{ $option['group']->id }}" @selected((string) $selectedParent === (string) $option['group']->id)>
                                    {{ str_repeat('— ', $option['depth']) }}{{ $isAr ? $option['group']->name_ar : $option['group']->name_en }}
                                </option>
                            @endforeach
                        </select>
                    <small class="field-help">{{ $isAr ? 'اختر العنصر الأعلى في التسلسل إن وجد.' : 'Choose the parent record when applicable.' }}</small>
                        @error('parent_id')
                            <p class="field-error" id="parent_id-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="order_no">{{ $t['order_no'] }}</label>
                        <input
                            id="order_no"
                            placeholder="1" name="order_no"
                            type="text" inputmode="numeric" data-number
                            data-min="0"
                            value="{{ old('order_no', $group->order_no) }}"
                            class="input @error('order_no') is-invalid @enderror"
                            aria-describedby="order_no-hint"
                            @error('order_no') aria-invalid="true" @enderror
                        >
                    <small class="field-help">{{ $isAr ? 'رقم أصغر للظهور أولًا.' : 'Lower numbers appear first.' }}</small>
                        <p class="page-subtitle" id="order_no-hint">{{ $t['order_hint'] }}</p>
                        @error('order_no')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                        <a class="btn btn-sidebar" href="{{ route('dash.permissions.index') }}">{{ $t['cancel'] }}</a>
                    </div>
                </form>
            @else
                <form class="form-stack" method="POST" action="{{ $isEdit ? route('dash.permissions.update', $permission) : route('dash.permissions.store') }}">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="name">{{ $t['name'] }}</label>
                        @if ($isBuiltin)
                            <input type="hidden" name="name" value="{{ $permission->name }}">
                            <input id="name" type="text" dir="ltr" value="{{ $permission->name }}" readonly class="input" aria-describedby="name-hint">
                            <p class="page-subtitle" id="name-hint">{{ $t['name_locked'] }}</p>
                        @else
                            @if (! $isEdit)
                                @php
                                    $permModules = [
                                        'orders' => $isAr ? 'الطلبات' : 'Orders',
                                        'products' => $isAr ? 'المنتجات' : 'Products',
                                        'inventory' => $isAr ? 'المخزون' : 'Inventory',
                                        'categories' => $isAr ? 'التصنيفات' : 'Categories',
                                        'store_categories' => $isAr ? 'تصنيفات المتاجر' : 'Store categories',
                                        'variations' => $isAr ? 'الخيارات' : 'Variations',
                                        'drafts' => $isAr ? 'مسودات الموظفين' : 'Staff drafts',
                                        'vendors' => $isAr ? 'المتاجر' : 'Vendors',
                                        'branches' => $isAr ? 'الفروع' : 'Branches',
                                        'drivers' => $isAr ? 'السائقون' : 'Drivers',
                                        'coupons' => $isAr ? 'الكوبونات' : 'Coupons',
                                        'offers' => $isAr ? 'العروض' : 'Offers',
                                        'ads' => $isAr ? 'الإعلانات' : 'Ads',
                                        'approvals' => $isAr ? 'الموافقات' : 'Approvals',
                                        'users' => $isAr ? 'المستخدمون' : 'Users',
                                        'roles' => $isAr ? 'الأدوار' : 'Roles',
                                        'permissions' => $isAr ? 'الصلاحيات' : 'Permissions',
                                        'contacts' => $isAr ? 'رسائل التواصل' : 'Contacts',
                                        'sms' => $isAr ? 'سجل SMS' : 'SMS log',
                                        'cms' => $isAr ? 'صفحات التطبيق' : 'CMS',
                                        'settings' => $isAr ? 'الإعدادات' : 'Settings',
                                    ];
                                    $permActions = [
                                        'view' => $isAr ? 'عرض' : 'View',
                                        'create' => $isAr ? 'إضافة' : 'Create',
                                        'edit' => $isAr ? 'تعديل' : 'Edit',
                                        'delete' => $isAr ? 'حذف' : 'Delete',
                                        'approve' => $isAr ? 'اعتماد / رفض' : 'Approve / reject',
                                        'export' => $isAr ? 'تصدير' : 'Export',
                                        'manage' => $isAr ? 'إدارة كاملة' : 'Full manage',
                                    ];
                                @endphp
                                <div class="field" data-perm-batch>
                                    <label for="perm_module">{{ $isAr ? 'القسم (الوحدة)' : 'Module' }}</label>
                                    <select id="perm_module" name="module" class="input" data-perm-module>
                                        <option value="">{{ $isAr ? 'اختر القسم...' : 'Choose module...' }}</option>
                                        @foreach ($permModules as $modKey => $modLabel)
                                            <option value="{{ $modKey }}" data-label="{{ $modLabel }}" @selected(old('module') === $modKey)>{{ $modLabel }} ({{ $modKey }})</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="module_label" value="{{ old('module_label') }}" data-perm-module-label>

                                    <div class="checkbox-group-head" style="margin-block-start: 12px;">
                                        <span>{{ $isAr ? 'الأفعال (يمكنك اختيار أكثر من فعل دفعة واحدة)' : 'Actions (select multiple at once)' }}</span>
                                        <div class="checkbox-group-tools">
                                            <span class="field-help" data-select-count="perm_actions">0 / {{ count($permActions) }}</span>
                                            <label class="checkbox-select-all">
                                                <input type="checkbox" data-select-all="perm_actions">
                                                <span>{{ $isAr ? 'تحديد الكل' : 'Select all' }}</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="checkbox-grid">
                                        @foreach ($permActions as $actKey => $actLabel)
                                            <label class="checkbox-card">
                                                <input
                                                    type="checkbox"
                                                    name="actions[]"
                                                    value="{{ $actKey }}"
                                                    data-select-group="perm_actions"
                                                    data-perm-action-box
                                                    data-label="{{ $actLabel }}"
                                                    @checked(in_array($actKey, (array) old('actions', []), true))
                                                >
                                                <span>{{ $actLabel }} <small class="field-help" dir="ltr">({{ $actKey }})</small></span>
                                            </label>
                                            <input type="hidden" name="action_labels[{{ $actKey }}]" value="{{ $actLabel }}">
                                        @endforeach
                                    </div>
                                    <small class="field-help">{{ $isAr ? 'عند اختيار القسم والأفعال، تُنشأ جميع الصلاحيات المحددة معاً وتُتخطى أي صلاحية موجودة مسبقاً.' : 'Selecting a module and actions creates all checked permissions together and skips duplicates.' }}</small>
                                </div>

                                <details class="inline-variants" style="margin-block-start: 8px;">
                                    <summary>{{ $isAr ? 'أو إدخال اسم صلاحية يدوياً (صلاحية واحدة)' : 'Or enter a single custom permission name' }}</summary>
                                    <div style="margin-block-start: 10px;">
                                        <input
                                            id="name"
                                            name="name"
                                            type="text"
                                            dir="ltr"
                                            value="{{ old('name', $permission->name) }}"
                                            placeholder="{{ $t['name_hint'] }}"
                                            maxlength="255"
                                            class="input @error('name') is-invalid @enderror"
                                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                        >
                                        <small class="field-help">{{ $isAr ? 'مثال: catalog.view' : 'Example: catalog.view' }}</small>
                                    </div>
                                </details>
                            @else
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    dir="ltr"
                                    value="{{ old('name', $permission->name) }}"
                                    placeholder="{{ $t['name_hint'] }}"
                                    required
                                    maxlength="255"
                                    class="input @error('name') is-invalid @enderror"
                                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                >
                                <small class="field-help">{{ $isAr ? 'مثال: catalog.view' : 'Example: catalog.view' }}</small>
                            @endif
                            @error('name')
                                <p class="field-error" id="name-error">{{ $message }}</p>
                            @enderror
                            @error('actions')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                            @error('module')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="field">
                        <label for="label">{{ $t['label'] }}</label>
                        <input
                            id="label"
                            name="label"
                            type="text"
                            value="{{ old('label', $permission->label) }}"
                            placeholder="{{ $t['label_hint'] }}"
                            maxlength="255"
                            class="input @error('label') is-invalid @enderror"
                            @error('label') aria-invalid="true" aria-describedby="label-error" @enderror
                        >
                        @error('label')
                            <p class="field-error" id="label-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="group_id">{{ $t['group_parent'] }}</label>
                        <select id="group_id" name="group_id" class="input @error('group_id') is-invalid @enderror" @error('group_id') aria-invalid="true" aria-describedby="group_id-error" @enderror>
                            <option value="">{{ $t['group_none'] }}</option>
                            @foreach ($groupOptions as $option)
                                <option value="{{ $option['group']->id }}" @selected((string) $selectedGroup === (string) $option['group']->id)>
                                    {{ str_repeat('— ', $option['depth']) }}{{ $isAr ? $option['group']->name_ar : $option['group']->name_en }}
                                </option>
                            @endforeach
                        </select>
                        @error('group_id')
                            <p class="field-error" id="group_id-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ $isEdit ? $t['submit_edit'] : $t['submit_create'] }}</button>
                        <a class="btn btn-sidebar" href="{{ route('dash.permissions.index') }}">{{ $t['cancel'] }}</a>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
