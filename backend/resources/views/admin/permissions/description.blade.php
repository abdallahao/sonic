@if ($isAr)
    <small class="field-help">{{ match ($permission->name) {
        'admin.access' => 'دخول لوحة الإدارة وإدارة المنصة. مخصصة للمدير.',
        'vendor.access' => 'دخول لوحة التاجر لإدارة متجره ومنتجاته وطلباته.',
        'driver.access' => 'دخول السائق لمتابعة طلبات التوصيل المخصصة له.',
        'user.access' => 'استخدام حساب العميل للتسوق ومتابعة الطلبات.',
        default => $permission->label ?: 'صلاحية مخصصة. حدّد وصف الإجراء في حقل التسمية قبل إسنادها.',
    } }}</small>
@endif
