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
        Route::get('studio-settings', [Agency\StudioSettingController::class, 'edit'])->name('studio-settings.edit');
        Route::put('studio-settings', [Agency\StudioSettingController::class, 'update'])->name('studio-settings.update');
        Route::resource('studio-studies', Agency\StudioStudyController::class)->except('show');
        Route::resource('offers', Agency\StudioOfferController::class)->except('show');
        Route::resource('service-categories', Agency\ServiceCategoryController::class)->except('show');
        Route::resource('services', Agency\ServiceController::class)->except('show');
        Route::resource('project-leads', Agency\ProjectLeadController::class)->only(['index', 'show', 'update']);
        Route::get('portfolio-profile', [Agency\PortfolioProfileController::class, 'edit'])->name('portfolio-profile.edit');
        Route::put('portfolio-profile', [Agency\PortfolioProfileController::class, 'update'])->name('portfolio-profile.update');
        Route::resource('portfolio-skills', Agency\PortfolioSkillController::class)->except('show');
        Route::resource('work-experiences', Agency\WorkExperienceController::class)->except('show');
        Route::resource('educations', Agency\EducationController::class)->except('show');
        Route::resource('portfolio-projects', Agency\PortfolioProjectController::class)->except('show');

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

Route::permanentRedirect('account/{path?}', '/contact?type=support')->where('path', '.*');

foreach (['products', 'products/{path}', 'categories/{path}', 'tags/{path}', 'collections/{path}', 'bundles', 'bundles/{path}', 'checkout/{path}', 'thank-you'] as $legacy) {
    Route::get($legacy, fn () => redirect('/', 301))->where('path', '.*');
}

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/

Route::name('storefront.')->group(function () {
    Route::get('/', [Storefront\HomeController::class, 'index'])->name('home');

    Route::get('studio/mark/{version}.png', Storefront\StudioMarkController::class)
        ->where('version', '[0-9a-f]{64}')->name('mark');

    Route::get('blog', [Storefront\BlogController::class, 'index'])->name('blog.index');
    Route::get('blog/{slug}', [Storefront\BlogController::class, 'show'])->name('blog.show');

    Route::get('services', [Storefront\ServiceController::class, 'index'])->name('services.index');
    Route::get('services/{slug}', [Storefront\ServiceController::class, 'show'])->name('services.show');
    // Vita-Origin AI assistant / chatbot retired for Vita-Origin (outbound AI disabled).
    Route::get('offers', [Storefront\OfferController::class, 'index'])->name('offers.index');
    Route::get('offers/{slug}', [Storefront\OfferController::class, 'show'])->name('offers.show');
    Route::permanentRedirect('demos', '/services');
    Route::permanentRedirect('portfolio', '/about');
    Route::permanentRedirect('portfolio/{slug}', '/about')->where('slug', '.*');
    Route::get('start', [Storefront\ProjectInquiryController::class, 'show'])->name('inquiry');
    Route::post('start', [Storefront\ProjectInquiryController::class, 'store'])->middleware('throttle:contact')->name('inquiry.store');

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
