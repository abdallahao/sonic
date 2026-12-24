<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SmsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Vendor\AdController;
use App\Http\Controllers\Vendor\CouponController;
use App\Http\Controllers\Vendor\DraftController;
use App\Http\Controllers\Vendor\InventoryController;
use App\Http\Controllers\Vendor\OfferController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\StoreCategoryController;
use App\Http\Controllers\Vendor\SubVendorController;
use App\Http\Controllers\Vendor\VariationController;
use App\Http\Middleware\DashboardAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth('web')->check()) {
        return redirect()->route('dashboard');
    }

    return app(SessionController::class)->create(request());
});

// Web panel guest session routes; login attempts are rate-limited per IP.
Route::get('/login', [SessionController::class, 'create'])->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

// Locale switch persists in session; GET is kept for plain language links.
// Live session language is reflected in dir/lang by SessionController and DashboardAccess.
Route::match(['get', 'post'], '/language/{locale}', [SessionController::class, 'language'])
    ->whereIn('locale', ['ar', 'en'])
    ->name('language.switch');

// Logout stays web-auth only so inactive/disabled accounts can still end their session.
Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('logout');

// Any future panel route can opt into the same role/status/session gate.
Route::middleware(DashboardAccess::class)->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');

    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::get('/account/edit', [AccountController::class, 'edit'])->name('account.edit');

    // Web form posts; PUT/PATCH accepted for conventional clients. Alias path keeps both route names.
    Route::match(['post', 'put', 'patch'], '/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::match(['post', 'put', 'patch'], '/account/password/update', [AccountController::class, 'updatePassword'])->name('account.password.update');

    // Admin user management; controller re-checks the Admin role for server authorization.
    Route::prefix('/dashboard')->name('dash.')->group(function () {
        Route::get('drafts', [DraftController::class, 'index'])->name('drafts.index');
        Route::get('drafts/template', [DraftController::class, 'template'])->name('drafts.template');
        Route::post('drafts', [DraftController::class, 'store'])->name('drafts.store');
        Route::post('drafts/{id}', [DraftController::class, 'decide'])->whereNumber('id')->name('drafts.decide');
        Route::get('store-categories/{file?}', [StoreCategoryController::class, 'index'])->whereIn('file', ['template', 'export'])->name('storeCategories');
        Route::post('store-categories', [StoreCategoryController::class, 'store'])->name('storeCategories.store');
        Route::post('store-categories/{id}/decision', [StoreCategoryController::class, 'decide'])->whereNumber('id')->name('storeCategories.decide');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::match(['post', 'put', 'patch'], '/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Admin role management; controller re-checks the Admin role for server authorization.
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::match(['post', 'put', 'patch'], '/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        // Admin permission and hierarchy-group management; controller re-checks the Admin role.
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
        Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
        Route::match(['post', 'put', 'patch'], '/permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');

        Route::get('/permission-groups/create', [PermissionController::class, 'createGroup'])->name('permissions.groups.create');
        Route::post('/permission-groups', [PermissionController::class, 'storeGroup'])->name('permissions.groups.store');
        Route::get('/permission-groups/{group}/edit', [PermissionController::class, 'editGroup'])->name('permissions.groups.edit');
        Route::match(['post', 'put', 'patch'], '/permission-groups/{group}', [PermissionController::class, 'updateGroup'])->name('permissions.groups.update');
        Route::delete('/permission-groups/{group}', [PermissionController::class, 'destroyGroup'])->name('permissions.groups.destroy');

        // Admin vendor management; controller re-checks the Admin role for server authorization.
        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/create', [VendorController::class, 'create'])->name('vendors.create');
        Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
        Route::get('/vendors/{vendor}/edit', [VendorController::class, 'edit'])->name('vendors.edit');
        Route::match(['post', 'put', 'patch'], '/vendors/{vendor}', [VendorController::class, 'update'])->name('vendors.update');
        Route::delete('/vendors/{vendor}', [VendorController::class, 'destroy'])->name('vendors.destroy');

        // Admin driver management; controller re-checks the Admin role for server authorization.
        Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
        Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
        Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
        Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
        Route::match(['post', 'put', 'patch'], '/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
        Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');

        // Admin lookup management; controller allowlists table identifiers and re-checks the Admin role.
        Route::get('/lookups', [LookupController::class, 'index'])->name('lookups.index');
        Route::get('/lookups/{table}/create', [LookupController::class, 'create'])->name('lookups.create');
        Route::post('/lookups/{table}', [LookupController::class, 'store'])->name('lookups.store');
        Route::get('/lookups/{table}/{lookup}/edit', [LookupController::class, 'edit'])->name('lookups.edit');
        Route::match(['post', 'put', 'patch'], '/lookups/{table}/{lookup}', [LookupController::class, 'update'])->name('lookups.update');
        Route::delete('/lookups/{table}/{lookup}', [LookupController::class, 'destroy'])->name('lookups.destroy');

        // Admin SMS log metadata; controller masks phones and re-checks the Admin role.
        Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');

        // Admin contact inbox; controller re-checks the Admin role for server authorization.
        Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
        Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::match(['post', 'put', 'patch'], '/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');

        // Admin core settings; controller allowlists country/province/currency tables and re-checks Admin.
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::get('/settings/{type}/create', [SettingController::class, 'create'])->name('settings.create');
        Route::post('/settings/{type}', [SettingController::class, 'store'])->name('settings.store');
        Route::get('/settings/{type}/{setting}/edit', [SettingController::class, 'edit'])->name('settings.edit');
        Route::match(['post', 'put', 'patch'], '/settings/{type}/{setting}', [SettingController::class, 'update'])->name('settings.update');
        Route::delete('/settings/{type}/{setting}', [SettingController::class, 'destroy'])->name('settings.destroy');

        // Order listing/details; Admin sees all orders, Vendor sees only own seller orders.
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [AdminOrderController::class, 'export'])->name('orders.export');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->whereNumber('order')->name('orders.show');

        // Order fulfillment workflow; controller scopes Vendor to own seller orders.
        Route::get('/fulfillment', [VendorOrderController::class, 'index'])->name('fulfillment.index');
        Route::get('/fulfillment/{order}', [VendorOrderController::class, 'show'])->whereNumber('order')->name('fulfillment.show');
        Route::match(['post', 'put', 'patch'], '/fulfillment/{order}/status', [VendorOrderController::class, 'updateStatus'])->whereNumber('order')->name('fulfillment.status');

        Route::get('/products/excel/preview', fn () => redirect()->route('dash.products.excel'));
        Route::get('/products/excel/{action?}', [ProductController::class, 'excel'])
            ->whereIn('action', ['template', 'export'])->name('products.excel');
        Route::post('/products/excel/{action}', [ProductController::class, 'excel'])
            ->whereIn('action', ['preview', 'confirm'])->name('products.import');

        // Product management; Admin manages all products, Vendor is scoped to own products via policy.
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['post', 'put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/duplicate', [ProductController::class, 'duplicate'])->whereNumber('product')->name('products.duplicate');
        Route::post('/products/{product}/restore', [ProductController::class, 'restore'])->whereNumber('product')->name('products.restore');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Product variations; Admin manages all, Vendor is scoped to own products via policy.
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/bulk', [InventoryController::class, 'bulk'])->name('inventory.bulk');
        Route::post('/inventory/undo', [InventoryController::class, 'undo'])->name('inventory.undo');

        Route::get('/variations', [VariationController::class, 'index'])->name('variations.index');
        Route::get('/variations/create', [VariationController::class, 'create'])->name('variations.create');
        Route::post('/variations', [VariationController::class, 'store'])->name('variations.store');
        Route::get('/variations/{variation}/edit', [VariationController::class, 'edit'])->name('variations.edit');
        Route::match(['post', 'put', 'patch'], '/variations/{variation}', [VariationController::class, 'update'])->name('variations.update');
        Route::delete('/variations/{variation}', [VariationController::class, 'destroy'])->name('variations.destroy');

        // Coupon management; Admin manages all coupons, Vendor is scoped to own coupons via controller checks.
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
        Route::match(['post', 'put', 'patch'], '/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

        // Offer management; Admin manages all offers, Vendor is scoped to own offers and products.
        Route::get('/offers', [OfferController::class, 'index'])->name('offers.index');
        Route::get('/offers/create', [OfferController::class, 'create'])->name('offers.create');
        Route::post('/offers', [OfferController::class, 'store'])->name('offers.store');
        Route::get('/offers/{offer}/edit', [OfferController::class, 'edit'])->name('offers.edit');
        Route::match(['post', 'put', 'patch'], '/offers/{offer}', [OfferController::class, 'update'])->name('offers.update');
        Route::delete('/offers/{offer}', [OfferController::class, 'destroy'])->name('offers.destroy');

        // Ad management; Admin manages all ads, Vendor is scoped to own ads and approval is forced pending.
        Route::get('/ads', [AdController::class, 'index'])->name('ads.index');
        Route::get('/ads/create', [AdController::class, 'create'])->name('ads.create');
        Route::post('/ads', [AdController::class, 'store'])->name('ads.store');
        Route::get('/ads/{ad}/edit', [AdController::class, 'edit'])->name('ads.edit');
        Route::match(['post', 'put', 'patch'], '/ads/{ad}', [AdController::class, 'update'])->name('ads.update');
        Route::delete('/ads/{ad}', [AdController::class, 'destroy'])->name('ads.destroy');

        // Branch management; Admin manages all branches, Vendor only own direct child branches.
        Route::get('/branches', [SubVendorController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', [SubVendorController::class, 'create'])->name('branches.create');
        Route::post('/branches', [SubVendorController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}/edit', [SubVendorController::class, 'edit'])->name('branches.edit');
        Route::match(['post', 'put', 'patch'], '/branches/{branch}', [SubVendorController::class, 'update'])->name('branches.update');
        Route::delete('/branches/{branch}', [SubVendorController::class, 'destroy'])->name('branches.destroy');

        // Admin category management; controller re-checks the Admin role and blocks hierarchy cycles.
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::match(['post', 'put', 'patch'], '/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Admin attribute management; controller re-checks Admin and blocks in-use deletions.
        Route::get('/attributes', [AttributeController::class, 'index'])->name('attributes.index');
        Route::get('/attributes/create', [AttributeController::class, 'create'])->name('attributes.create');
        Route::post('/attributes', [AttributeController::class, 'store'])->name('attributes.store');
        Route::get('/attributes/{attribute}/edit', [AttributeController::class, 'edit'])->name('attributes.edit');
        Route::match(['post', 'put', 'patch'], '/attributes/{attribute}', [AttributeController::class, 'update'])->name('attributes.update');
        Route::delete('/attributes/{attribute}', [AttributeController::class, 'destroy'])->name('attributes.destroy');

        Route::post('/attributes/{attribute}/values', [AttributeController::class, 'storeValue'])->name('attributes.values.store');
        Route::match(['post', 'put', 'patch'], '/attributes/{attribute}/values/{value}', [AttributeController::class, 'updateValue'])->name('attributes.values.update');
        Route::delete('/attributes/{attribute}/values/{value}', [AttributeController::class, 'destroyValue'])->name('attributes.values.destroy');

        // Admin CMS management; controller allowlists the two CMS tables and re-checks the Admin role.
        Route::get('/cms', [CmsController::class, 'index'])->name('cms.index');
        Route::get('/cms/{table}/create', [CmsController::class, 'create'])->name('cms.create');
        Route::post('/cms/{table}', [CmsController::class, 'store'])->name('cms.store');
        Route::get('/cms/{table}/edit/{id?}', [CmsController::class, 'edit'])->name('cms.edit');
        Route::get('/cms/{table}/{id}/edit', [CmsController::class, 'edit']);
        Route::match(['post', 'put', 'patch'], '/cms/{table}/{id?}', [CmsController::class, 'update'])->name('cms.update');
        Route::delete('/cms/{table}/{id?}', [CmsController::class, 'destroy'])->name('cms.destroy');

        // Admin approval panel; controller resolves whitelisted approval types and re-checks Admin.
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/bulk', [ApprovalController::class, 'bulk'])->name('approvals.bulk');
        Route::get('/approvals/{type}/{approval}/edit', [ApprovalController::class, 'edit'])->name('approvals.edit');
        Route::match(['post', 'put', 'patch'], '/approvals/{type}/{approval}', [ApprovalController::class, 'update'])->name('approvals.update');
    });
});
