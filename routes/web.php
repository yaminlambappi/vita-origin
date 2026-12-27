<?php

use App\Http\Controllers\AdminConsole\MenuController;
use App\Http\Controllers\AdminConsole\PermissionController;
use App\Http\Controllers\AdminConsole\UserRoleController;
use App\Http\Controllers\Agency;
use App\Http\Controllers\Content;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Operations;
use App\Http\Controllers\Storefront;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel (/admin)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->middleware(['auth', 'noindex'])->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role_permission_check')->group(function () {
        Route::resource('users', UserController::class);
        Route::post('users/update-status/{id}', [UserController::class, 'updateStatus'])->name('users.update-status');
        Route::get('users/{user}/password-reset', [UserController::class, 'passwordReset'])->name('users.password-reset');
        Route::post('users-bulk-upload', [UserController::class, 'bulkUpload'])->name('users.bulk-upload');

        Route::resource('pages', Content\PageController::class)->except('show');
        // Homepage / catalog admin (interim: services & offers tables present beverage products)
        Route::get('studio-settings', [Agency\StudioSettingController::class, 'edit'])->name('studio-settings.edit');
        Route::put('studio-settings', [Agency\StudioSettingController::class, 'update'])->name('studio-settings.update');
        Route::resource('offers', Agency\StudioOfferController::class)->except('show');
        Route::resource('service-categories', Agency\ServiceCategoryController::class)->except('show');
        Route::resource('services', Agency\ServiceController::class)->except('show');
        Route::resource('project-leads', Agency\ProjectLeadController::class)->only(['index', 'show', 'update']);
        // LamLab portfolio / studio-studies admin removed in Phase 0 (see KEEP_REMOVE_REFACTOR.md)

        Route::resource('faqs', Content\FaqController::class)->except('show');
        Route::resource('posts', Content\PostController::class)->except('show');
        Route::resource('testimonials', Content\TestimonialController::class)->except('show');
        Route::resource('enquiries', Content\EnquiryController::class)->only(['index', 'show', 'update']);
        Route::post('enquiries/{enquiry}/reply', [Content\EnquiryController::class, 'reply'])->name('enquiries.reply');
        Route::get('newsletter-subscribers/export', [Content\NewsletterSubscriberController::class, 'export'])->name('newsletter-subscribers.export');
        Route::resource('newsletter-subscribers', Content\NewsletterSubscriberController::class)->only(['index', 'destroy']);
        Route::get('settings', [Content\StoreSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings/{group}', [Content\StoreSettingsController::class, 'update'])->name('settings.update');

        // Operations (beverage manufacturing ERP)
        Route::resource('items', Operations\ItemController::class)->except(['show', 'destroy']);
        Route::resource('partners', Operations\PartnerController::class)->except(['show', 'destroy']);
        Route::resource('purchase-orders', Operations\PurchaseOrderController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('purchase-orders/{purchase_order}/submit', [Operations\PurchaseOrderController::class, 'submit'])->name('purchase-orders.submit');
        Route::post('purchase-orders/{purchase_order}/approve', [Operations\PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('purchase-orders/{purchase_order}/receive', [Operations\PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::get('stock-balances', [Operations\StockBalanceController::class, 'index'])->name('stock-balances.index');
        Route::get('lots', [Operations\LotController::class, 'index'])->name('lots.index');
        Route::get('lots/{lot}', [Operations\LotController::class, 'show'])->name('lots.show');
        Route::post('lots/{lot}/release', [Operations\LotController::class, 'release'])->name('lots.release');
        Route::post('lots/{lot}/block', [Operations\LotController::class, 'block'])->name('lots.block');
        Route::get('recalls', [Operations\RecallController::class, 'index'])->name('recalls.index');
        Route::get('recalls/trace', [Operations\RecallController::class, 'show'])->name('recalls.show');

        // Manage Website (Page-Specific CMS & Media Library)
        Route::prefix('cms')->name('cms.')->group(function () {
            Route::get('home', [Content\WebsiteCmsController::class, 'editHome'])->name('home.edit');
            Route::put('home', [Content\WebsiteCmsController::class, 'updateHome'])->name('home.update');
            Route::get('about', [Content\WebsiteCmsController::class, 'editAbout'])->name('about.edit');
            Route::put('about', [Content\WebsiteCmsController::class, 'updateAbout'])->name('about.update');
            Route::get('products-page', [Content\WebsiteCmsController::class, 'editProductsPage'])->name('products-page.edit');
            Route::put('products-page', [Content\WebsiteCmsController::class, 'updateProductsPage'])->name('products-page.update');
            Route::get('dealership', [Content\WebsiteCmsController::class, 'editDealership'])->name('dealership.edit');
            Route::put('dealership', [Content\WebsiteCmsController::class, 'updateDealership'])->name('dealership.update');
            Route::get('contact', [Content\WebsiteCmsController::class, 'editContact'])->name('contact.edit');
            Route::put('contact', [Content\WebsiteCmsController::class, 'updateContact'])->name('contact.update');
            Route::get('navigation', [Content\WebsiteCmsController::class, 'editNavigation'])->name('navigation.edit');
            Route::put('navigation', [Content\WebsiteCmsController::class, 'updateNavigation'])->name('navigation.update');
            Route::get('footer', [Content\WebsiteCmsController::class, 'editFooter'])->name('footer.edit');
            Route::put('footer', [Content\WebsiteCmsController::class, 'updateFooter'])->name('footer.update');
            Route::get('media', [Content\WebsiteCmsController::class, 'mediaIndex'])->name('media.index');
            Route::post('media', [Content\WebsiteCmsController::class, 'mediaStore'])->name('media.store');
            Route::put('media/{mediaAsset}', [Content\WebsiteCmsController::class, 'mediaUpdate'])->name('media.update');
            Route::delete('media/{mediaAsset}', [Content\WebsiteCmsController::class, 'mediaDestroy'])->name('media.destroy');
            Route::get('pages/{slug}', [Content\WebsiteCmsController::class, 'editCustomPage'])->name('custom-page.edit');
            Route::post('revisions/{revision}/rollback', [Content\WebsiteCmsController::class, 'rollbackRevision'])->name('revisions.rollback');
        });

        // 03–10 — Complete Business ERP Modules
        Route::prefix('erp')->name('erp.')->group(function () {
            Route::get('orders', [Operations\ErpOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/create', [Operations\ErpOrderController::class, 'create'])->name('orders.create');
            Route::post('orders', [Operations\ErpOrderController::class, 'store'])->name('orders.store');
            Route::get('orders/customers', [Operations\ErpOrderController::class, 'customerOrders'])->name('orders.customers');
            Route::get('orders/dealers', [Operations\ErpOrderController::class, 'dealerOrders'])->name('orders.dealers');
            Route::get('orders/distributors', [Operations\ErpOrderController::class, 'distributorOrders'])->name('orders.distributors');
            Route::get('orders/{order}', [Operations\ErpOrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/confirm', [Operations\ErpOrderController::class, 'confirm'])->name('orders.confirm');
            Route::post('orders/{order}/cancel', [Operations\ErpOrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('orders/{order}/dispatch', [Operations\ErpOrderController::class, 'dispatchOrder'])->name('orders.dispatch');
            Route::post('orders/{order}/invoice', [Operations\ErpOrderController::class, 'generateInvoice'])->name('orders.invoice');
            Route::post('orders/{order}/payment', [Operations\ErpOrderController::class, 'recordPayment'])->name('orders.payment');
            Route::post('orders/{order}/return', [Operations\ErpOrderController::class, 'processReturn'])->name('orders.return');
            Route::get('dealership-applications', [Operations\ErpOrderController::class, 'dealershipApplications'])->name('dealership-applications.index');
            Route::post('dealership-applications/{application}/review', [Operations\ErpOrderController::class, 'reviewApplication'])->name('dealership-applications.review');
            Route::get('customers', [Operations\ErpOrderController::class, 'customers'])->name('customers.index');
            Route::get('invoices', [Operations\ErpOrderController::class, 'invoices'])->name('invoices.index');
            Route::get('payments', [Operations\ErpOrderController::class, 'payments'])->name('payments.index');
            Route::get('returns', [Operations\ErpOrderController::class, 'returns'])->name('returns.index');
            // Inventory Management
            Route::get('inventory/overview', [Operations\ErpInventoryController::class, 'overview'])->name('inventory.overview');
            Route::get('products', [Operations\ErpInventoryController::class, 'products'])->name('products.index');
            Route::get('products/create', [Operations\ErpInventoryController::class, 'createProduct'])->name('products.create');
            Route::post('products', [Operations\ErpInventoryController::class, 'storeProduct'])->name('products.store');
            Route::get('products/{product}/edit', [Operations\ErpInventoryController::class, 'editProduct'])->name('products.edit');
            Route::put('products/{product}', [Operations\ErpInventoryController::class, 'updateProduct'])->name('products.update');
            Route::get('product-categories', [Operations\ErpInventoryController::class, 'categories'])->name('product-categories.index');
            Route::post('product-categories', [Operations\ErpInventoryController::class, 'storeCategory'])->name('product-categories.store');
            Route::get('product-variants', [Operations\ErpInventoryController::class, 'variants'])->name('product-variants.index');
            Route::post('product-variants/conversions', [Operations\ErpInventoryController::class, 'storeConversion'])->name('product-variants.conversions.store');
            Route::get('stock/in', [Operations\ErpInventoryController::class, 'stockIn'])->name('stock.in');
            Route::post('stock/in', [Operations\ErpInventoryController::class, 'storeStockIn'])->name('stock.in.store');
            Route::get('stock/out', [Operations\ErpInventoryController::class, 'stockOut'])->name('stock.out');
            Route::post('stock/out', [Operations\ErpInventoryController::class, 'storeStockOut'])->name('stock.out.store');
            Route::get('stock/transfers', [Operations\ErpInventoryController::class, 'transfers'])->name('stock.transfers');
            Route::post('stock/transfers', [Operations\ErpInventoryController::class, 'storeTransfer'])->name('stock.transfers.store');
            Route::get('stock/adjustments', [Operations\ErpInventoryController::class, 'adjustments'])->name('stock.adjustments');
            Route::post('stock/adjustments', [Operations\ErpInventoryController::class, 'storeAdjustment'])->name('stock.adjustments.store');
            Route::get('stock/movements', [Operations\ErpInventoryController::class, 'movements'])->name('stock.movements');
            Route::get('stock/low-stock', [Operations\ErpInventoryController::class, 'lowStock'])->name('stock.low-stock');

            // Warehouse Management
            Route::get('warehouses/overview', [Operations\ErpWarehouseController::class, 'overview'])->name('warehouses.overview');
            Route::get('warehouses', [Operations\ErpWarehouseController::class, 'warehouses'])->name('warehouses.index');
            Route::post('warehouses', [Operations\ErpWarehouseController::class, 'storeWarehouse'])->name('warehouses.store');
            Route::get('raw-materials', [Operations\ErpWarehouseController::class, 'rawMaterials'])->name('raw-materials.index');
            Route::post('raw-materials', [Operations\ErpWarehouseController::class, 'storeRawMaterial'])->name('raw-materials.store');
            Route::get('raw-material-categories', [Operations\ErpWarehouseController::class, 'rawMaterialCategories'])->name('raw-material-categories.index');
            Route::post('raw-material-categories', [Operations\ErpWarehouseController::class, 'storeRawMaterialCategory'])->name('raw-material-categories.store');
            Route::get('suppliers', [Operations\ErpWarehouseController::class, 'suppliers'])->name('suppliers.index');
            Route::post('suppliers', [Operations\ErpWarehouseController::class, 'storeSupplier'])->name('suppliers.store');
            Route::get('goods-received', [Operations\ErpWarehouseController::class, 'goodsReceived'])->name('goods-received.index');
            Route::get('dealers', [Operations\ErpWarehouseController::class, 'dealers'])->name('dealers.index');
            Route::post('dealers', [Operations\ErpWarehouseController::class, 'storeDealer'])->name('dealers.store');
            Route::get('distributors', [Operations\ErpWarehouseController::class, 'distributors'])->name('distributors.index');
            Route::post('distributors', [Operations\ErpWarehouseController::class, 'storeDistributor'])->name('distributors.store');
            Route::get('warehouse-transfers', [Operations\ErpWarehouseController::class, 'warehouseTransfers'])->name('warehouse-transfers.index');
            Route::post('warehouse-transfers/{transfer}/approve', [Operations\ErpWarehouseController::class, 'approveTransfer'])->name('warehouse-transfers.approve');
            Route::post('warehouse-transfers/{transfer}/dispatch', [Operations\ErpWarehouseController::class, 'dispatchTransfer'])->name('warehouse-transfers.dispatch');
            Route::post('warehouse-transfers/{transfer}/receive', [Operations\ErpWarehouseController::class, 'receiveTransfer'])->name('warehouse-transfers.receive');
            Route::get('damaged-expired', [Operations\ErpWarehouseController::class, 'damagedExpired'])->name('damaged-expired.index');
            // Production Management
            Route::get('production/overview', [Operations\ErpProductionController::class, 'overview'])->name('production.overview');
            Route::get('recipes', [Operations\ErpProductionController::class, 'recipes'])->name('recipes.index');
            Route::post('recipes', [Operations\ErpProductionController::class, 'storeRecipe'])->name('recipes.store');
            Route::get('production/planning', [Operations\ErpProductionController::class, 'planning'])->name('production.planning');
            Route::get('production-orders', [Operations\ErpProductionController::class, 'productionOrders'])->name('production-orders.index');
            Route::post('production-orders', [Operations\ErpProductionController::class, 'storeProductionOrder'])->name('production-orders.store');
            Route::get('production-batches', [Operations\ErpProductionController::class, 'productionBatches'])->name('production-batches.index');
            Route::post('production-orders/{workOrder}/output', [Operations\ErpProductionController::class, 'recordBatchOutput'])->name('production-orders.output');
            Route::get('material-consumption', [Operations\ErpProductionController::class, 'materialConsumption'])->name('material-consumption.index');
            Route::post('production-orders/{workOrder}/consume', [Operations\ErpProductionController::class, 'storeConsumption'])->name('production-orders.consume');
            Route::get('quality-control', [Operations\ErpProductionController::class, 'qualityControl'])->name('quality-control.index');
            Route::post('quality-control', [Operations\ErpProductionController::class, 'storeInspection'])->name('quality-control.store');
            Route::get('wastage', [Operations\ErpProductionController::class, 'wastage'])->name('wastage.index');

            // Delivery Management
            Route::get('delivery/pending', [Operations\ErpDeliveryController::class, 'pendingDispatch'])->name('delivery.pending');
            Route::get('shipments', [Operations\ErpDeliveryController::class, 'shipments'])->name('shipments.index');
            Route::post('shipments/{shipment}/status', [Operations\ErpDeliveryController::class, 'updateShipmentStatus'])->name('shipments.status');
            Route::get('delivery/tracking', [Operations\ErpDeliveryController::class, 'tracking'])->name('delivery.tracking');
            Route::get('delivery-personnel', [Operations\ErpDeliveryController::class, 'personnel'])->name('delivery-personnel.index');
            Route::post('delivery-personnel', [Operations\ErpDeliveryController::class, 'storePersonnel'])->name('delivery-personnel.store');
            Route::get('delivery-zones', [Operations\ErpDeliveryController::class, 'zones'])->name('delivery-zones.index');
            Route::post('delivery-zones', [Operations\ErpDeliveryController::class, 'storeZone'])->name('delivery-zones.store');
            Route::get('delivery/completed', [Operations\ErpDeliveryController::class, 'completed'])->name('delivery.completed');
            Route::get('delivery/failed', [Operations\ErpDeliveryController::class, 'failed'])->name('delivery.failed');
            // Finance & Expenses
            Route::get('finance/overview', [Operations\ErpFinanceController::class, 'overview'])->name('finance.overview');
            Route::get('finance/revenue', [Operations\ErpFinanceController::class, 'revenue'])->name('finance.revenue');
            Route::get('finance/payments', [Operations\ErpFinanceController::class, 'payments'])->name('finance.payments');
            Route::get('finance/receivables', [Operations\ErpFinanceController::class, 'receivables'])->name('finance.receivables');
            Route::get('finance/payables', [Operations\ErpFinanceController::class, 'payables'])->name('finance.payables');
            Route::post('finance/supplier-invoices', [Operations\ErpFinanceController::class, 'storeSupplierInvoice'])->name('finance.supplier-invoices.store');
            Route::post('finance/supplier-invoices/{supplierInvoice}/pay', [Operations\ErpFinanceController::class, 'paySupplierInvoice'])->name('finance.supplier-invoices.pay');
            Route::get('expenses', [Operations\ErpFinanceController::class, 'expenses'])->name('expenses.index');
            Route::post('expenses', [Operations\ErpFinanceController::class, 'storeExpense'])->name('expenses.store');
            Route::get('expense-categories', [Operations\ErpFinanceController::class, 'expenseCategories'])->name('expense-categories.index');
            Route::post('expense-categories', [Operations\ErpFinanceController::class, 'storeExpenseCategory'])->name('expense-categories.store');
            Route::get('finance/production-costs', [Operations\ErpFinanceController::class, 'productionCosts'])->name('finance.production-costs');

            // Reports & Analytics
            Route::get('reports/summary', [Operations\ErpReportController::class, 'summary'])->name('reports.summary');
            Route::get('reports/sales', [Operations\ErpReportController::class, 'sales'])->name('reports.sales');
            Route::get('reports/orders', [Operations\ErpReportController::class, 'orders'])->name('reports.orders');
            Route::get('reports/stock', [Operations\ErpReportController::class, 'stock'])->name('reports.stock');
            Route::get('reports/stock-movements', [Operations\ErpReportController::class, 'stockMovements'])->name('reports.stock-movements');
            Route::get('reports/delivery', [Operations\ErpReportController::class, 'delivery'])->name('reports.delivery');
            Route::get('reports/dealers', [Operations\ErpReportController::class, 'dealers'])->name('reports.dealers');
            Route::get('reports/distributors', [Operations\ErpReportController::class, 'distributors'])->name('reports.distributors');
            Route::get('reports/suppliers', [Operations\ErpReportController::class, 'suppliers'])->name('reports.suppliers');
            Route::get('reports/raw-materials', [Operations\ErpReportController::class, 'rawMaterials'])->name('reports.raw-materials');
            Route::get('reports/procurement', [Operations\ErpReportController::class, 'procurement'])->name('reports.procurement');
            Route::get('reports/production', [Operations\ErpReportController::class, 'production'])->name('reports.production');
            Route::get('reports/expiry-wastage', [Operations\ErpReportController::class, 'expiryWastage'])->name('reports.expiry-wastage');
            Route::get('reports/costs', [Operations\ErpReportController::class, 'costs'])->name('reports.costs');
            Route::get('reports/profitability', [Operations\ErpReportController::class, 'profitability'])->name('reports.profitability');

            // Administration & Global Search
            Route::get('business-settings', [Operations\ErpAdminController::class, 'businessSettings'])->name('business-settings.edit');
            Route::put('business-settings', [Operations\ErpAdminController::class, 'updateBusinessSettings'])->name('business-settings.update');
            Route::get('notification-settings', [Operations\ErpAdminController::class, 'notificationSettings'])->name('notification-settings.edit');
            Route::put('notification-settings', [Operations\ErpAdminController::class, 'updateNotificationSettings'])->name('notification-settings.update');
            Route::get('audit-logs', [Operations\ErpAdminController::class, 'auditLogs'])->name('audit-logs.index');
            Route::get('search', [Operations\ErpAdminController::class, 'globalSearch'])->name('search');
        });

        Route::prefix('console')
            ->middleware(['admin_console_access'])
            ->group(function () {
                Route::resource('menus', MenuController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::delete('permissions/{permission}/destroy-not-exists', [PermissionController::class, 'destroy_not_exists'])->name('permissions.destroy-not-exists');
                Route::resource('permissions', PermissionController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::get('sync-permissions', [PermissionController::class, 'syncPermissions'])->name('permissions.sync');
                Route::get('sync-controller-permissions/{permission}', [PermissionController::class, 'sync_controller_permissions'])->name('permissions.sync-controller-permissions');
                Route::resource('user-roles', UserRoleController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::get('user-roles/{user_role}/config', [UserRoleController::class, 'config'])->name('user-roles.config');
                Route::put('user-roles/{user_role}/update-menus', [UserRoleController::class, 'updateMenus'])->name('user-roles.update-menus');
                Route::put('user-roles/{user_role}/update-permissions', [UserRoleController::class, 'updatePermissions'])->name('user-roles.update-permissions');
                Route::get('system-info', [UserRoleController::class, 'system_info'])->name('system-info');
                // Phase 0.4 component preview (private, auth-only)
                Route::get('component-preview', [Storefront\HomeController::class, 'preview'])->name('component-preview');
            });
    });
});

// Admin URLs from before the storefront existed.
Route::redirect('dashboard', '/admin/dashboard', 301);
Route::get('users/{path?}', fn (?string $path = null) => redirect('/admin/users' . ($path ? "/{$path}" : ''), 301))->where('path', '.*');
Route::get('admin-console/{path?}', fn (?string $path = null) => redirect('/admin/console' . ($path ? "/{$path}" : ''), 301))->where('path', '.*');

/*
|--------------------------------------------------------------------------
| Webhooks
|--------------------------------------------------------------------------
*/

// Legacy digital-commerce URLs (retired). Do NOT include /products or /checkout — those are active Vita-Origin commerce routes.
foreach (['categories/{path}', 'tags/{path}', 'collections/{path}', 'bundles', 'bundles/{path}', 'thank-you'] as $legacy) {
    Route::get($legacy, fn () => redirect('/', 301))->where('path', '.*');
}

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/

Route::name('storefront.')->group(function () {
    Route::get('/', [Storefront\HomeController::class, 'index'])->name('home');

    Route::get('home/bottle/{mediaAsset:uuid}', [Storefront\HomeController::class, 'heroImage'])
        ->whereUuid('mediaAsset')->middleware('signed:relative')->name('hero-image');

    Route::get('studio/mark/{version}.png', Storefront\StudioMarkController::class)
        ->where('version', '[0-9a-f]{64}')->name('mark');

    Route::get('blog', [Storefront\BlogController::class, 'index'])->name('blog.index');
    Route::get('blog/{slug}', [Storefront\BlogController::class, 'show'])->name('blog.show');

    // Public catalogue (§2.6): /products is canonical; /services 301 for any indexed URLs.
    Route::get('products', [Storefront\ServiceController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [Storefront\ServiceController::class, 'show'])->name('products.show');
    Route::permanentRedirect('services', '/products');
    Route::get('services/{slug}', fn (string $slug) => redirect('/products/' . $slug, 301));
    Route::get('offers', [Storefront\OfferController::class, 'index'])->name('offers.index');
    Route::get('offers/{slug}', [Storefront\OfferController::class, 'show'])->name('offers.show');
    Route::permanentRedirect('demos', '/products');
    Route::permanentRedirect('portfolio', '/about');
    Route::permanentRedirect('portfolio/{slug}', '/about')->where('slug', '.*');
    Route::get('start', [Storefront\ProjectInquiryController::class, 'show'])->name('inquiry');
    Route::post('start', [Storefront\ProjectInquiryController::class, 'store'])->middleware('throttle:contact')->name('inquiry.store');

    // Public Ordering, Shopping Cart, Checkout, Order Confirmation, Dealership & Order Tracking
    Route::get('order', [Storefront\PublicOrderingController::class, 'cart'])->name('cart');
    Route::get('cart', [Storefront\PublicOrderingController::class, 'cart'])->name('cart.view');
    Route::post('order/cart/add', [Storefront\PublicOrderingController::class, 'addToCart'])->name('cart.add');
    Route::post('order/cart/update', [Storefront\PublicOrderingController::class, 'updateCart'])->name('cart.update');
    Route::post('order/cart/remove', [Storefront\PublicOrderingController::class, 'removeFromCart'])->name('cart.remove');
    Route::post('order/cart/clear', [Storefront\PublicOrderingController::class, 'clearCart'])->name('cart.clear');
    Route::get('checkout', [Storefront\PublicOrderingController::class, 'checkout'])->name('checkout');
    Route::get('order/checkout', [Storefront\PublicOrderingController::class, 'checkout'])->name('checkout.order');
    Route::post('order/checkout', [Storefront\PublicOrderingController::class, 'placeOrder'])->middleware('throttle:checkout')->name('checkout.store');
    Route::post('checkout', [Storefront\PublicOrderingController::class, 'placeOrder'])->middleware('throttle:checkout')->name('checkout.submit');
    Route::get('order/confirmation/{token}', [Storefront\PublicOrderingController::class, 'confirmation'])->name('orders.confirmation');
    Route::post('b2b/orders', [Storefront\PublicOrderingController::class, 'placeB2bOrder'])->name('b2b.orders.store');
    Route::get('dealership', [Storefront\DealerPortalController::class, 'dealershipLanding'])->name('dealership.index');
    Route::post('dealership/apply', [Storefront\PublicOrderingController::class, 'applyDealership'])->middleware('throttle:contact')->name('dealership.apply');
    Route::get('track-order/{token?}', [Storefront\PublicOrderingController::class, 'trackOrder'])->name('orders.track');

    // Customer Registration & Account Portal (B2C)
    Route::middleware('guest')->group(function () {
        Route::get('register', [Storefront\CustomerAccountController::class, 'showRegister'])->name('register');
        Route::post('register', [Storefront\CustomerAccountController::class, 'register'])->name('register.store');
    });
    Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
        Route::get('/', [Storefront\CustomerAccountController::class, 'index'])->name('index');
        Route::put('profile', [Storefront\CustomerAccountController::class, 'updateProfile'])->name('profile.update');
        Route::post('orders/{order}/reorder', [Storefront\CustomerAccountController::class, 'reorder'])->name('orders.reorder');
        Route::post('orders/{order}/cancel', [Storefront\CustomerAccountController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('orders/{order}/return', [Storefront\CustomerAccountController::class, 'requestReturn'])->name('orders.return');
    });

    // Dealer & Distributor Account Activation & Wholesale Portal (B2B)
    Route::get('dealer/activate/{token}', [Storefront\DealerPortalController::class, 'showActivation'])->name('dealer.activate');
    Route::post('dealer/activate/{token}', [Storefront\DealerPortalController::class, 'activateAccount'])->name('dealer.activate.store');
    Route::middleware('auth')->prefix('dealer')->name('dealer.')->group(function () {
        Route::get('dashboard', [Storefront\DealerPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('orders', [Storefront\DealerPortalController::class, 'placeWholesaleOrder'])->name('orders.store');
        Route::post('orders/{order}/reorder', [Storefront\DealerPortalController::class, 'reorder'])->name('orders.reorder');
        Route::post('orders/{order}/cancel', [Storefront\DealerPortalController::class, 'cancelOrder'])->name('orders.cancel');
    });
    Route::redirect('portal', '/dealer/dashboard');

    Route::get('faq', [Storefront\FaqController::class, 'index'])->name('faq');
    Route::get('contact', [Storefront\ContactController::class, 'show'])->name('contact');
    Route::post('contact', [Storefront\ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

    Route::post('newsletter', [Storefront\NewsletterController::class, 'store'])->middleware('throttle:newsletter')->name('newsletter.subscribe');
    Route::get('newsletter/confirm/{token}', [Storefront\NewsletterController::class, 'confirm'])->middleware('noindex')->name('newsletter.confirm');
    Route::get('newsletter/unsubscribe/{token}', [Storefront\NewsletterController::class, 'unsubscribe'])->middleware('noindex')->name('newsletter.unsubscribe');
    Route::post('newsletter/unsubscribe/{token}', [Storefront\NewsletterController::class, 'confirmUnsubscribe'])->middleware('noindex')->name('newsletter.unsubscribe.confirm');

    Route::get('sitemap.xml', [Storefront\SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('robots.txt', [Storefront\SeoController::class, 'robots'])->name('robots');
    Route::get('llms.txt', [Storefront\SeoController::class, 'llms'])->name('llms');

    Route::get('pages/{slug}', [Storefront\PageController::class, 'show'])->name('pages.show');
    Route::get('{slug}', [Storefront\PageController::class, 'show'])
        ->whereIn('slug', \App\Models\Page::ROOT_SLUGS)
        ->name('pages.root');
});

require __DIR__ . '/auth.php';
