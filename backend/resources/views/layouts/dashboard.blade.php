@php
    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $dir = $isAr ? 'rtl' : 'ltr';
    $t = $isAr ? [
        'title' => 'لوحة التحكم | Sonic',
        'skip' => 'تخطَّ إلى المحتوى الرئيسي',
        'nav_label' => 'التنقل الرئيسي',
        'panel_label' => 'لوحة تحكم Sonic',
        'dashboard' => 'لوحة التحكم',
        'overview' => 'نظرة عامة',
        'language' => 'اللغة',
        'arabic' => 'العربية',
        'english' => 'English',
        'account' => 'الحساب',
        'logout' => 'تسجيل الخروج',
        'role_admin' => 'مدير',
        'role_vendor' => 'تاجر',
        'role_user' => 'مستخدم',
        'role_guest' => 'زائر',
        'management' => 'إدارة المنصة',
        'nav_users' => 'المستخدمون',
        'nav_roles' => 'الأدوار',
        'nav_permissions' => 'الصلاحيات',
        'nav_vendors' => 'المتاجر',
        'nav_drivers' => 'السائقون',
        'nav_lookups' => 'قوائم النظام (الحالات والعملات)',
        'nav_cms' => 'صفحات التطبيق',
        'nav_contacts' => 'رسائل التواصل',
        'nav_sms' => 'سجل رسائل SMS',
        'nav_settings' => 'الإعدادات',
        'nav_categories' => 'التصنيفات',
        'nav_attributes' => 'الخصائص',
        'nav_variations' => 'الخيارات',
        'nav_branches' => 'الفروع',
        'nav_coupons' => 'الكوبونات',
        'nav_offers' => 'العروض',
        'nav_ads' => 'الإعلانات',
        'nav_approvals' => 'الموافقات',
        'nav_products' => 'المنتجات',
        'nav_drafts' => 'مسودات الموظفين',
        'nav_store_categories' => 'تصنيفات المتاجر',
        'nav_inventory' => 'المخزون السريع',
        'nav_menu' => 'القائمة',
        'nav_orders' => 'الطلبات',
        'nav_fulfillment' => 'التجهيز والتوصيل',
    ] : [
        'title' => 'Dashboard | Sonic',
        'skip' => 'Skip to main content',
        'nav_label' => 'Main navigation',
        'panel_label' => 'Sonic dashboard',
        'dashboard' => 'Dashboard',
        'overview' => 'Overview',
        'language' => 'Language',
        'arabic' => 'العربية',
        'english' => 'English',
        'account' => 'Account',
        'logout' => 'Log out',
        'role_admin' => 'Admin',
        'role_vendor' => 'Vendor',
        'role_user' => 'User',
        'role_guest' => 'Guest',
        'management' => 'Platform management',
        'nav_users' => 'Users',
        'nav_roles' => 'Roles',
        'nav_permissions' => 'Permissions',
        'nav_vendors' => 'Vendors',
        'nav_drivers' => 'Drivers',
        'nav_lookups' => 'System lists (statuses and currencies)',
        'nav_cms' => 'App pages',
        'nav_contacts' => 'Contact messages',
        'nav_sms' => 'SMS log',
        'nav_settings' => 'Settings',
        'nav_categories' => 'Categories',
        'nav_attributes' => 'Attributes',
        'nav_variations' => 'Variations',
        'nav_branches' => 'Branches',
        'nav_coupons' => 'Coupons',
        'nav_offers' => 'Offers',
        'nav_ads' => 'Ads',
        'nav_approvals' => 'Approvals',
        'nav_products' => 'Products',
        'nav_drafts' => 'Staff drafts',
        'nav_store_categories' => 'Store categories',
        'nav_inventory' => 'Quick inventory',
        'nav_menu' => 'Menu',
        'nav_orders' => 'Orders',
        'nav_fulfillment' => 'Fulfillment',
    ];

    $currentUser = auth()->user();
    $userRoles = $currentUser?->roles()
        ->where('guard_name', 'web')
        ->pluck('name')
        ->all() ?? [];
    $roleName = $currentUser?->roles()
        ->where('guard_name', 'web')
        ->whereIn('name',['Admin','Vendor','VendorStaff'])
        ->value('name');
    $roleLabel = match ($roleName) {
        'Admin' => $t['role_admin'],
        'Vendor' => $t['role_vendor'],'VendorStaff'=>$isAr?'مدخل بيانات':'Data entry',
        'User' => $t['role_user'],
        default => $t['role_guest'],
    };
    $initial = mb_substr($currentUser?->full_name ?? 'S', 0, 1);

    // Navigation entries render only when the route exists and the current role may access them.
    $navItems = [
        ['route' => 'dash.users.index', 'label' => $t['nav_users'], 'roles' => ['Admin']],
        ['route' => 'dash.roles.index', 'label' => $t['nav_roles'], 'roles' => ['Admin']],
        ['route' => 'dash.permissions.index', 'label' => $t['nav_permissions'], 'roles' => ['Admin']],
        ['route' => 'dash.vendors.index', 'label' => $t['nav_vendors'], 'roles' => ['Admin']],
        ['route' => 'dash.drivers.index', 'label' => $t['nav_drivers'], 'roles' => ['Admin']],
        ['route' => 'dash.lookups.index', 'label' => $t['nav_lookups'], 'roles' => ['Admin']],
        ['route' => 'dash.cms.index', 'label' => $t['nav_cms'], 'roles' => ['Admin']],
        ['route' => 'dash.contacts.index', 'label' => $t['nav_contacts'], 'roles' => ['Admin']],
        ['route' => 'dash.sms.index', 'label' => $t['nav_sms'], 'roles' => ['Admin']],
        ['route' => 'dash.settings.index', 'label' => $t['nav_settings'], 'roles' => ['Admin']],
        ['route' => 'dash.categories.index', 'label' => $t['nav_categories'], 'roles' => ['Admin']],
        ['route' => 'dash.attributes.index', 'label' => $t['nav_attributes'], 'roles' => ['Admin']],
        ['route' => 'dash.variations.index', 'label' => $t['nav_variations'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.branches.index', 'label' => $t['nav_branches'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.coupons.index', 'label' => $t['nav_coupons'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.offers.index', 'label' => $t['nav_offers'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.ads.index', 'label' => $t['nav_ads'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.approvals.index', 'label' => $t['nav_approvals'], 'roles' => ['Admin']],
        ['route' => 'dash.products.index', 'label' => $t['nav_products'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.drafts.index', 'label' => $t['nav_drafts'], 'roles' => ['Admin', 'Vendor', 'VendorStaff']],
        ['route' => 'dash.storeCategories', 'label' => $t['nav_store_categories'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.inventory.index', 'label' => $t['nav_inventory'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.orders.index', 'label' => $t['nav_orders'], 'roles' => ['Admin', 'Vendor']],
        ['route' => 'dash.fulfillment.index', 'label' => $t['nav_fulfillment'], 'roles' => ['Vendor']],
    ];
    if (in_array('Vendor', $userRoles, true) && !in_array('Admin', $userRoles, true)) {
        $panel = app(\App\Services\Panel\PanelContext::class);
        $shop = $panel->ownVendor($currentUser);
        if (!$shop || !$panel->vendorIsActive($shop)) {
            $navItems = array_filter($navItems, fn ($item) => !in_array($item['route'], ['dash.storeCategories', 'dash.inventory.index'], true));
        }
    }
    $visibleNav = array_values(array_filter(
        $navItems,
        fn (array $item): bool => array_intersect($userRoles, $item['roles']) !== [] && Route::has($item['route'])
    ));
    $navActive = fn (string $name): bool => str_contains($name, '.index') ? request()->routeIs($name, str_replace('.index', '.*', $name)) : request()->routeIs($name, $name.'.*');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1340">
    <title>@yield('title', $t['title'])</title>
    @include('layouts.theme')
    @include('layouts.favicon')
    <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('sonic.css') }}">
    <script src="{{ asset('sonic.js') }}" defer></script>
</head>
<body class="dashboard-body">
    <a class="skip-link" href="#main-content">{{ $t['skip'] }}</a>

    <div class="app-shell">
        <aside class="sidebar" aria-label="{{ $t['panel_label'] }}">
            @include('layouts.brand', ['destination'=>'dashboard'])
            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="side-nav">@include('layouts.icon', ['icon'=>'menu']) {{ $t['nav_menu'] }}</button>
            <nav id="side-nav" class="side-nav" aria-label="{{ $t['nav_label'] }}">
                
                @unless (in_array('VendorStaff', $userRoles, true))
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>{{ $t['dashboard'] }}</span>
                </a>
                @if (Route::has('account'))
                    <a class="nav-link {{ request()->routeIs('account*') ? 'is-active' : '' }}" href="{{ route('account') }}" @if (request()->routeIs('account*')) aria-current="page" @endif>
                        @include('layouts.icon', ['icon'=>'user-round']) <span>{{ $t['account'] }}</span>
                    </a>
                @endif
                @endunless
                @php
                    $groups = [
                        [$isAr ? 'الكتالوج' : 'Catalog', ['products','inventory','drafts','storeCategories','variations','attributes','categories','vendors','branches']],
                        [$isAr ? 'الطلبات والتوصيل' : 'Orders & delivery', ['orders','fulfillment','drivers']],
                        [$isAr ? 'التسويق' : 'Marketing', ['offers','coupons','ads']],
                        [$isAr ? 'المستخدمون والصلاحيات' : 'Users & access', ['users','roles','permissions']],
                        [$isAr ? 'النظام' : 'System', ['approvals','lookups','settings','cms','sms','contacts']],
                    ];
                    $icons = [
                        'products'=>'package', 'inventory'=>'warehouse', 'drafts'=>'files', 'storeCategories'=>'folders',
                        'variations'=>'list-tree', 'attributes'=>'sliders-horizontal', 'categories'=>'shapes',
                        'vendors'=>'store', 'branches'=>'map-pin', 'orders'=>'shopping-bag', 'fulfillment'=>'truck',
                        'drivers'=>'bike', 'offers'=>'tags', 'coupons'=>'ticket', 'ads'=>'megaphone',
                        'users'=>'users', 'roles'=>'shield-check', 'permissions'=>'key-round', 'approvals'=>'clipboard-check',
                        'lookups'=>'list', 'settings'=>'settings', 'cms'=>'file-text', 'sms'=>'message-square', 'contacts'=>'mail',
                    ];
                    $links = collect($visibleNav)->keyBy(fn ($item) => explode('.', $item['route'])[1]);
                @endphp
                @foreach ($groups as [$heading, $keys])
                    @if ($links->only($keys)->isNotEmpty())
                        <section class="nav-group" aria-labelledby="nav-{{ $loop->index }}">
                            <h2 id="nav-{{ $loop->index }}" class="side-nav-title">{{ $heading }}</h2>
                            @foreach ($keys as $key)
                                @continue(! $links->has($key))
                                @php($item = $links->get($key))
                                <a class="nav-link {{ $navActive($item['route']) ? 'is-active' : '' }}"
                                   href="{{ route($item['route']) }}" @if ($navActive($item['route'])) aria-current="page" @endif>
                                    @include('layouts.icon', ['icon'=>$icons[$key]])
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </section>
                    @endif
                @endforeach
            </nav>

            <div class="sidebar-footer">
                <div class="profile-card">
                    <span class="avatar" aria-hidden="true">{{ $initial }}</span>
                    <span class="profile-meta">
                        <strong>{{ $currentUser?->full_name }}</strong>
                        <span>{{ $roleLabel }}</span>
                    </span>
                </div>


            </div>
        </aside>

        <main id="main-content" class="main-content" tabindex="-1">
            <header class="topbar">
                <span class="panel-label">{{ $t['panel_label'] }}</span>
                @include('layouts.theme-toggle')
                <button type="button" class="btn header-tool-btn" data-sound-toggle aria-pressed="false" aria-label="{{ $isAr ? 'كتم/تفعيل صوت الإشعارات' : 'Mute/unmute notification sound' }}" title="{{ $isAr ? 'صوت الإشعارات' : 'Notification sound' }}">@include('layouts.icon', ['icon'=>'volume-2'])@include('layouts.icon', ['icon'=>'volume-x'])</button>
                @include('layouts.language')
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-logout" type="submit" aria-label="{{ $t['logout'] }}">@include('layouts.icon', ['icon'=>'log-out']) <span>{{ $t['logout'] }}</span></button>
                </form>
            </header>
            <div class="workspace">
                @unless(request()->routeIs('dash.fulfillment.index'))
                    @include('layouts.page-guide')
                @endunless
                @yield('content')
            </div>
            <footer class="panel-footer">
                @include('layouts.brand', ['destination'=>'dashboard'])
                <small>© {{ date('Y') }} Sonic</small>
            </footer>
        </main>
    </div>
    <dialog id="confirm-action" aria-labelledby="confirm-message">
        <p id="confirm-message"></p>
        <form method="dialog">
            <button type="submit" class="btn" value="cancel" autofocus>{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
            <button type="submit" class="btn btn-danger" value="confirm">{{ $isAr ? 'تأكيد الحذف' : 'Confirm deletion' }}</button>
        </form>
    </dialog>
    <div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true">
        @if (session('status'))
            <div class="toast toast-success" data-toast data-sound="success" role="status">
                <span>{{ session('status') }}</span>
                @if (is_array(session('undo')) && !empty(session('undo.url')))
                    <form method="post" action="{{ session('undo.url') }}" class="toast-undo-form">
                        @csrf
                        <button type="submit" class="btn toast-undo-btn">{{ session('undo.label') ?? ($isAr ? 'تراجع' : 'Undo') }}</button>
                    </form>
                @endif
                <button type="button" class="toast-close" data-toast-close aria-label="{{ $isAr ? 'إغلاق' : 'Close' }}">×</button>
                <div class="toast-progress"></div>
            </div>
        @elseif ($errors->any())
            <div class="toast toast-error" data-toast data-sound="error" role="alert">
                <span>{{ $errors->first() }}</span>
                <button type="button" class="toast-close" data-toast-close aria-label="{{ $isAr ? 'إغلاق' : 'Close' }}">×</button>
                <div class="toast-progress"></div>
            </div>
        @endif
    </div>
</body>
</html>
