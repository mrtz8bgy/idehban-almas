<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceCategoryController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\FinanceTransactionController;
use App\Http\Controllers\Admin\ManagementDashboardController;
use App\Http\Controllers\Admin\ProjectCostController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\JobAssignmentController;
use App\Http\Controllers\Admin\JobDescriptionController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MarketerController;
use App\Http\Controllers\Admin\MarketerLinkController;
use App\Http\Controllers\Admin\NetworkController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PriceController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\ReminderController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Customer\PortalProjectController;
use App\Http\Controllers\Admin\SupportSettingController;
use App\Http\Controllers\Admin\SupportReportController;
use App\Http\Controllers\Admin\RequirementController;
use App\Http\Controllers\Customer\PortalController;
use App\Http\Controllers\Customer\PortalTicketController;
use App\Http\Controllers\Customer\PortalRequirementController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\WithdrawalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\PageController;
use App\Http\Controllers\PublicSite\PublicOrderController;
use App\Http\Controllers\PublicSite\PublicProductController;
use Illuminate\Support\Facades\Route;

/* =========================================================
 | سایت عمومی — بدون احراز هویت (فاز ۳)
 ========================================================= */
Route::get('/', [HomeController::class, 'index'])->name('public.home');
Route::get('/products', [PublicProductController::class, 'index'])->name('public.products.index');
Route::get('/products/{productSlug}', [PublicProductController::class, 'show'])
    ->where('productSlug', '[a-z0-9\-]+')->name('public.products.show');
Route::get('/pricing', [PublicProductController::class, 'pricing'])->name('public.pricing');
Route::get('/order/{productSlug}', [PublicOrderController::class, 'show'])
    ->where('productSlug', '[a-z0-9\-]+')->name('public.order.show');
Route::post('/order/{productSlug}', [PublicOrderController::class, 'store'])
    ->where('productSlug', '[a-z0-9\-]+')->middleware('throttle:10,1')->name('public.order.store');
Route::get('/order/success/{code}', [PublicOrderController::class, 'success'])
    ->where('code', '[A-Z0-9\-]+')->name('public.order.success');
Route::get('/consult', [PageController::class, 'consultShow'])->name('public.consult');
Route::post('/consult', [PageController::class, 'consultStore'])->middleware('throttle:10,1')->name('public.consult.store');
Route::get('/about-us', [PageController::class, 'about'])->name('public.about');
Route::get('/contact-us', [PageController::class, 'contact'])->name('public.contact');
Route::get('/r/{code}', [PageController::class, 'referral'])
    ->where('code', '[A-Za-z0-9\-]{3,30}')->middleware('throttle:30,1')->name('public.referral');

require __DIR__.'/auth.php';

Route::middleware(['auth', 'active'])->group(function () {

    /* ---------------- پروفایل و اعلان‌ها (هر کاربر واردشده) ---------------- */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');

    /* ---------------- پنل مدیریت ---------------- */
    Route::prefix('admin')->name('admin.')->group(function () {

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search', [SearchController::class, 'index'])->name('search');

        /* ---------- کاربران ---------- */
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:org.user.view')->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])
            ->middleware('permission:org.user.create')->name('users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:org.user.create')->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:org.user.edit')->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:org.user.edit')->name('users.update');
        Route::post('/users/{user}/status', [UserController::class, 'setStatus'])
            ->middleware('permission:org.user.edit')->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:org.user.delete')->name('users.destroy');

        /* ---------- نقش‌ها ---------- */
        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:org.role.view')->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])
            ->middleware('permission:org.role.create')->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:org.role.create')->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:org.role.edit')->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:org.role.edit')->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:org.role.delete')->name('roles.destroy');

        /* ---------- مجوزها ---------- */
        Route::get('/permissions', [PermissionController::class, 'index'])
            ->middleware('permission:org.permission.view')->name('permissions.index');

        /* ---------- واحدهای سازمانی ---------- */
        Route::get('/departments', [DepartmentController::class, 'index'])
            ->middleware('permission:org.department.view')->name('departments.index');
        Route::get('/departments/create', [DepartmentController::class, 'create'])
            ->middleware('permission:org.department.create')->name('departments.create');
        Route::post('/departments', [DepartmentController::class, 'store'])
            ->middleware('permission:org.department.create')->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])
            ->middleware('permission:org.department.edit')->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])
            ->middleware('permission:org.department.edit')->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])
            ->middleware('permission:org.department.delete')->name('departments.destroy');

        /* ---------- شرح وظایف ---------- */
        Route::get('/job-descriptions', [JobDescriptionController::class, 'index'])
            ->middleware('permission:org.job_description.view')->name('job-descriptions.index');
        Route::get('/job-descriptions/create', [JobDescriptionController::class, 'create'])
            ->middleware('permission:org.job_description.create')->name('job-descriptions.create');
        Route::post('/job-descriptions', [JobDescriptionController::class, 'store'])
            ->middleware('permission:org.job_description.create')->name('job-descriptions.store');
        Route::get('/job-descriptions/{jobDescription}/edit', [JobDescriptionController::class, 'edit'])
            ->middleware('permission:org.job_description.edit')->name('job-descriptions.edit');
        Route::put('/job-descriptions/{jobDescription}', [JobDescriptionController::class, 'update'])
            ->middleware('permission:org.job_description.edit')->name('job-descriptions.update');
        Route::delete('/job-descriptions/{jobDescription}', [JobDescriptionController::class, 'destroy'])
            ->middleware('permission:org.job_description.delete')->name('job-descriptions.destroy');

        /* ---------- انتساب شرح وظایف ---------- */
        Route::get('/job-assignments', [JobAssignmentController::class, 'index'])
            ->middleware('permission:org.job_description.assign')->name('job-assignments.index');
        Route::get('/job-assignments/create', [JobAssignmentController::class, 'create'])
            ->middleware('permission:org.job_description.assign')->name('job-assignments.create');
        Route::post('/job-assignments', [JobAssignmentController::class, 'store'])
            ->middleware('permission:org.job_description.assign')->name('job-assignments.store');
        Route::put('/job-assignments/{assignment}', [JobAssignmentController::class, 'update'])
            ->middleware('permission:org.job_description.assign')->name('job-assignments.update');
        Route::delete('/job-assignments/{assignment}', [JobAssignmentController::class, 'destroy'])
            ->middleware('permission:org.job_description.assign')->name('job-assignments.destroy');

/*
|--------------------------------------------------------------------------
| پنل مدیریت — CRM (فاز ۲)
|--------------------------------------------------------------------------
*/

/* ---------- مشتریان ---------- */
Route::get('/customers', [CustomerController::class, 'index'])
    ->middleware('permission:crm.customer.view')->name('customers.index');
Route::get('/customers/create', [CustomerController::class, 'create'])
    ->middleware('permission:crm.customer.create')->name('customers.create');
Route::post('/customers', [CustomerController::class, 'store'])
    ->middleware('permission:crm.customer.create')->name('customers.store');
Route::get('/customers/{customer}', [CustomerController::class, 'show'])
    ->middleware('permission:crm.customer.view')->name('customers.show');
Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])
    ->middleware('permission:crm.customer.view')->name('customers.edit');
Route::put('/customers/{customer}', [CustomerController::class, 'update'])
    ->middleware('permission:crm.customer.view')->name('customers.update');
Route::post('/customers/{customer}/transfer', [CustomerController::class, 'transfer'])
    ->middleware('permission:crm.customer.transfer')->name('customers.transfer');
Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
    ->middleware('permission:crm.customer.delete')->name('customers.destroy');
Route::post('/customers/{customer}/contacts', [CustomerController::class, 'storeContact'])
    ->middleware('permission:crm.customer.view')->name('customers.contacts.store');
Route::post('/customers/{customer}/notes', [CustomerController::class, 'storeNote'])
    ->middleware('permission:crm.customer.view')->name('customers.notes.store');
Route::post('/customers/{customer}/activities', [CustomerController::class, 'storeActivity'])
    ->middleware('permission:crm.customer.view')->name('customers.activities.store');

/* ---------- سرنخ‌ها ---------- */
Route::get('/leads', [LeadController::class, 'index'])
    ->middleware('permission:crm.lead.view')->name('leads.index');
Route::get('/leads/create', [LeadController::class, 'create'])
    ->middleware('permission:crm.lead.create')->name('leads.create');
Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('permission:crm.lead.create')->name('leads.store');
Route::get('/leads/{lead}', [LeadController::class, 'show'])
    ->middleware('permission:crm.lead.view')->name('leads.show');
Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])
    ->middleware('permission:crm.lead.view')->name('leads.edit');
Route::put('/leads/{lead}', [LeadController::class, 'update'])
    ->middleware('permission:crm.lead.view')->name('leads.update');
Route::post('/leads/{lead}/status', [LeadController::class, 'setStatus'])
    ->middleware('permission:crm.lead.view')->name('leads.status');
Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])
    ->middleware('permission:crm.lead.convert')->name('leads.convert');
Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])
    ->middleware('permission:crm.lead.delete')->name('leads.destroy');

/* ---------- یادآورها ---------- */
Route::get('/reminders', [ReminderController::class, 'index'])
    ->middleware('permission:crm.reminder.view')->name('reminders.index');
Route::get('/reminders/create', [ReminderController::class, 'create'])
    ->middleware('permission:crm.reminder.create')->name('reminders.create');
Route::post('/reminders', [ReminderController::class, 'store'])
    ->middleware('permission:crm.reminder.create')->name('reminders.store');
Route::post('/reminders/{reminder}/done', [ReminderController::class, 'done'])
    ->middleware('permission:crm.reminder.view')->name('reminders.done');
Route::post('/reminders/{reminder}/cancel', [ReminderController::class, 'cancel'])
    ->middleware('permission:crm.reminder.view')->name('reminders.cancel');
Route::delete('/reminders/{reminder}', [ReminderController::class, 'destroy'])
    ->middleware('permission:crm.reminder.view')->name('reminders.destroy');

/* ---------- تنظیمات و ممیزی ---------- */
Route::get('/settings', [SettingController::class, 'edit'])
    ->middleware('permission:system.setting.view')->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])
            ->middleware('permission:system.setting.manage')->name('settings.update');

        /* ---------- اسلایدر صفحه اصلی سایت ---------- */
        Route::get('/slider', [SliderController::class, 'index'])
            ->middleware('permission:system.slider.view')->name('slider.index');
        Route::get('/slider/create', [SliderController::class, 'create'])
            ->middleware('permission:system.slider.manage')->name('slider.create');
        Route::post('/slider', [SliderController::class, 'store'])
            ->middleware('permission:system.slider.manage')->name('slider.store');
        Route::get('/slider/{slide}/edit', [SliderController::class, 'edit'])
            ->middleware('permission:system.slider.manage')->name('slider.edit');
        Route::put('/slider/{slide}', [SliderController::class, 'update'])
            ->middleware('permission:system.slider.manage')->name('slider.update');
        Route::delete('/slider/{slide}', [SliderController::class, 'destroy'])
            ->middleware('permission:system.slider.manage')->name('slider.destroy');

        Route::get('/audit', [AuditLogController::class, 'index'])
            ->middleware('permission:system.audit.view')->name('audit.index');

/*
|--------------------------------------------------------------------------
| پنل مدیریت — محصولات و تعرفه (فاز ۳)
|--------------------------------------------------------------------------
*/

/* ---------- محصولات ---------- */
Route::get('/products', [ProductController::class, 'index'])
    ->middleware('permission:catalog.product.view')->name('products.index');
Route::get('/products/create', [ProductController::class, 'create'])
    ->middleware('permission:catalog.product.create')->name('products.create');
Route::post('/products', [ProductController::class, 'store'])
    ->middleware('permission:catalog.product.create')->name('products.store');
Route::get('/products/{product}', [ProductController::class, 'show'])
    ->middleware('permission:catalog.product.view')->name('products.show');
Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
    ->middleware('permission:catalog.product.view')->name('products.edit');
Route::put('/products/{product}', [ProductController::class, 'update'])
    ->middleware('permission:catalog.product.edit')->name('products.update');
Route::post('/products/{product}', [ProductController::class, 'update'])
    ->middleware('permission:catalog.product.edit')->name('products.update.compat');
Route::delete('/products/{product}', [ProductController::class, 'destroy'])
    ->middleware('permission:catalog.product.delete')->name('products.destroy');
Route::post('/products/{product}/publish', [ProductController::class, 'togglePublish'])
    ->middleware('permission:catalog.product.edit')->name('products.publish');
Route::post('/products/{product}/features', [ProductController::class, 'storeFeature'])
    ->middleware('permission:catalog.product.edit')->name('products.features.store');
Route::delete('/products/{product}/features/{feature}', [ProductController::class, 'destroyFeature'])
    ->middleware('permission:catalog.product.edit')->name('products.features.destroy');

/* ---------- تعرفه‌ها (نسخه‌دار) ---------- */
Route::get('/prices', [PriceController::class, 'index'])
    ->middleware('permission:catalog.price.view')->name('prices.index');
Route::get('/prices/create', [PriceController::class, 'create'])
    ->middleware('permission:catalog.price.create')->name('prices.create');
Route::post('/prices', [PriceController::class, 'store'])
    ->middleware('permission:catalog.price.create')->name('prices.store');
Route::get('/prices/{price}/edit', [PriceController::class, 'edit'])
    ->middleware('permission:catalog.price.edit')->name('prices.edit');
Route::put('/prices/{price}', [PriceController::class, 'update'])
    ->middleware('permission:catalog.price.edit')->name('prices.update');
Route::delete('/prices/{price}', [PriceController::class, 'destroy'])
    ->middleware('permission:catalog.price.delete')->name('prices.destroy');
Route::post('/prices/{price}/approve', [PriceController::class, 'approve'])
    ->middleware('permission:catalog.price.approve')->name('prices.approve');

/* ---------- کمپین‌ها ---------- */
Route::get('/campaigns', [CampaignController::class, 'index'])
    ->middleware('permission:catalog.campaign.view')->name('campaigns.index');
Route::get('/campaigns/create', [CampaignController::class, 'create'])
    ->middleware('permission:catalog.campaign.create')->name('campaigns.create');
Route::post('/campaigns', [CampaignController::class, 'store'])
    ->middleware('permission:catalog.campaign.create')->name('campaigns.store');
Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])
    ->middleware('permission:catalog.campaign.view')->name('campaigns.edit');
Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])
    ->middleware('permission:catalog.campaign.edit')->name('campaigns.update');
Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])
    ->middleware('permission:catalog.campaign.delete')->name('campaigns.destroy');

/*
|--------------------------------------------------------------------------
| پنل مدیریت — فروش (فاز ۳)
|--------------------------------------------------------------------------
*/

/* ---------- سفارش‌ها ---------- */
Route::get('/orders', [OrderController::class, 'index'])
    ->middleware('permission:sales.order.view')->name('orders.index');
Route::get('/orders/create', [OrderController::class, 'create'])
    ->middleware('permission:sales.order.create')->name('orders.create');
Route::post('/orders', [OrderController::class, 'store'])
    ->middleware('permission:sales.order.create')->name('orders.store');
Route::get('/orders/{order}', [OrderController::class, 'show'])
    ->middleware('permission:sales.order.view')->name('orders.show');
Route::post('/orders/{order}/status', [OrderController::class, 'changeStatus'])
    ->middleware('permission:sales.order.edit')->name('orders.status');
Route::post('/orders/{order}/items', [OrderController::class, 'addItem'])
    ->middleware('permission:sales.order.edit')->name('orders.items.store');
Route::delete('/orders/{order}/items/{item}', [OrderController::class, 'removeItem'])
    ->middleware('permission:sales.order.edit')->name('orders.items.destroy');
Route::post('/orders/{order}/discount', [OrderController::class, 'applyDiscount'])
    ->middleware('permission:sales.order.edit')->name('orders.discount');

/* ---------- پیش‌فاکتورها ---------- */
Route::get('/quotations', [QuotationController::class, 'index'])
    ->middleware('permission:sales.quotation.view')->name('quotations.index');
Route::post('/quotations', [QuotationController::class, 'store'])
    ->middleware('permission:sales.quotation.create')->name('quotations.store');
Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])
    ->middleware('permission:sales.quotation.view')->name('quotations.show');
Route::post('/quotations/{quotation}/send', [QuotationController::class, 'send'])
    ->middleware('permission:sales.quotation.send')->name('quotations.send');
Route::post('/quotations/{quotation}/accept', [QuotationController::class, 'accept'])
    ->middleware('permission:sales.quotation.send')->name('quotations.accept');
Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])
    ->middleware('permission:sales.quotation.send')->name('quotations.reject');

/* ---------- قراردادها ---------- */
Route::get('/contracts', [ContractController::class, 'index'])
    ->middleware('permission:sales.contract.view')->name('contracts.index');
Route::post('/contracts', [ContractController::class, 'store'])
    ->middleware('permission:sales.contract.create')->name('contracts.store');
Route::get('/contracts/{contract}', [ContractController::class, 'show'])
    ->middleware('permission:sales.contract.view')->name('contracts.show');
Route::post('/contracts/{contract}/sign', [ContractController::class, 'sign'])
    ->middleware('permission:sales.contract.edit')->name('contracts.sign');
Route::post('/contracts/{contract}/complete', [ContractController::class, 'complete'])
    ->middleware('permission:sales.contract.edit')->name('contracts.complete');
Route::post('/contracts/{contract}/terminate', [ContractController::class, 'terminate'])
    ->middleware('permission:sales.contract.edit')->name('contracts.terminate');
Route::post('/contracts/{contract}/installments', [ContractController::class, 'addInstallments'])
    ->middleware('permission:sales.installment.manage')->name('contracts.installments');

/* ---------- پرداخت‌ها ---------- */
Route::get('/payments', [PaymentController::class, 'index'])
    ->middleware('permission:sales.payment.view')->name('payments.index');
Route::get('/payments/create', [PaymentController::class, 'create'])
    ->middleware('permission:sales.payment.create')->name('payments.create');
Route::post('/payments', [PaymentController::class, 'store'])
    ->middleware('permission:sales.payment.create')->name('payments.store');
Route::get('/payments/{payment}', [PaymentController::class, 'show'])
    ->middleware('permission:sales.payment.view')->name('payments.show');
Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])
    ->middleware('permission:sales.payment.confirm')->name('payments.confirm');
Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])
    ->middleware('permission:sales.payment.reject')->name('payments.reject');

/*
|--------------------------------------------------------------------------
| پنل مدیریت — شبکه بازاریابی، پورسانت، کیف پول و برداشت (فاز ۴)
|--------------------------------------------------------------------------
*/

/* ---------- درخت شبکه و بازاریابان ---------- */
Route::get('/network', [NetworkController::class, 'index'])
    ->middleware('permission:mlm.network.view')->name('network.index');
Route::post('/network/marketers', [NetworkController::class, 'storeMarketer'])
    ->middleware('permission:mlm.network.manage')->name('network.marketers.store');
Route::post('/network/marketers/{marketer}/approve', [NetworkController::class, 'approve'])
    ->middleware('permission:mlm.marketer.approve')->name('network.marketers.approve');
Route::post('/network/marketers/{marketer}/suspend', [NetworkController::class, 'suspend'])
    ->middleware('permission:mlm.marketer.deactivate')->name('network.marketers.suspend');
Route::post('/network/marketers/{marketer}/bank', [NetworkController::class, 'updateBank'])
    ->middleware('auth')->name('network.marketers.bank');

Route::get('/marketers', [MarketerController::class, 'index'])
    ->middleware('permission:mlm.marketer.view')->name('marketers.index');
Route::get('/marketers/{marketer}', [MarketerController::class, 'show'])
    ->middleware('permission:mlm.marketer.view')->name('marketers.show');

/* ---------- پنل بازاریاب (داده خود) ---------- */
Route::get('/my-links', [MarketerLinkController::class, 'links'])
    ->middleware('permission:mlm.referral.view')->name('my-links.index');
Route::get('/my-visits', [MarketerLinkController::class, 'visits'])
    ->middleware('permission:mlm.visit.view')->name('my-visits.index');
Route::get('/my-commissions', [MarketerLinkController::class, 'commissions'])
    ->middleware('permission:commission.calculation.view')->name('my-commissions.index');
Route::get('/my-wallet', [MarketerLinkController::class, 'wallet'])
    ->middleware('permission:wallet.wallet.view')->name('my-wallet.index');

/* ---------- انتساب‌ها ---------- */
Route::get('/attributions', [CommissionController::class, 'attributions'])
    ->middleware('permission:mlm.attribution.view')->name('attributions.index');
Route::post('/attributions/assign', [CommissionController::class, 'attributeOrder'])
    ->middleware('permission:mlm.attribution.override')->name('attributions.assign');

/* ---------- بازدیدهای لینک معرف ---------- */
Route::get('/referral-visits', [CommissionController::class, 'visits'])
    ->middleware('permission:mlm.visit.view')->name('referral-visits.index');

/* ---------- پورسانت‌ها ---------- */
Route::get('/commissions', [CommissionController::class, 'index'])
    ->middleware('permission:commission.calculation.view')->name('commissions.index');
Route::get('/commissions/{commission}', [CommissionController::class, 'show'])
    ->middleware('permission:commission.calculation.view')->name('commissions.show');
Route::post('/commissions/{commission}/approve', [CommissionController::class, 'approve'])
    ->middleware('permission:commission.calculation.approve')->name('commissions.approve');
Route::post('/commissions/approve-all', [CommissionController::class, 'approveAll'])
    ->middleware('permission:commission.calculation.approve')->name('commissions.approveAll');

/* ---------- کیف پول‌ها ---------- */
Route::get('/wallets', [WalletController::class, 'index'])
    ->middleware('permission:wallet.wallet.view')->name('wallets.index');
Route::get('/wallets/{wallet}', [WalletController::class, 'show'])
    ->middleware('permission:wallet.wallet.view')->name('wallets.show');
Route::post('/wallets/{wallet}/adjust', [WalletController::class, 'adjust'])
    ->middleware('permission:wallet.adjustment.create')->name('wallets.adjust');

/* ---------- برداشت‌ها ---------- */
Route::get('/withdrawals', [WithdrawalController::class, 'index'])
    ->middleware('permission:withdrawal.request.view')->name('withdrawals.index');
Route::post('/withdrawals', [WithdrawalController::class, 'store'])
    ->middleware('permission:withdrawal.request.create')->name('withdrawals.store');
Route::get('/withdrawals/{withdrawal}', [WithdrawalController::class, 'show'])
    ->middleware('permission:withdrawal.request.view')->name('withdrawals.show');
Route::post('/withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])
    ->middleware('permission:withdrawal.request.approve')->name('withdrawals.approve');
Route::post('/withdrawals/{withdrawal}/processing', [WithdrawalController::class, 'markProcessing'])
    ->middleware('permission:withdrawal.request.pay')->name('withdrawals.processing');
Route::post('/withdrawals/{withdrawal}/paid', [WithdrawalController::class, 'markPaid'])
    ->middleware('permission:withdrawal.request.pay')->name('withdrawals.paid');
Route::post('/withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])
    ->middleware('permission:withdrawal.request.reject')->name('withdrawals.reject');
Route::post('/withdrawals/{withdrawal}/cancel', [WithdrawalController::class, 'cancel'])
    ->middleware('permission:withdrawal.request.view')->name('withdrawals.cancel');

/*
|--------------------------------------------------------------------------
| پنل مدیریت — پشتیبانی و نیازمندی‌ها (فاز ۵)
|--------------------------------------------------------------------------
*/

Route::get('/tickets', [TicketController::class, 'index'])
    ->middleware('permission:support.ticket.view')->name('tickets.index');
Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
    ->middleware('permission:support.ticket.view')->name('tickets.show');
Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])
    ->middleware('permission:support.ticket.respond')->name('tickets.reply');
Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])
    ->middleware('permission:support.ticket.assign')->name('tickets.assign');
Route::post('/tickets/{ticket}/status', [TicketController::class, 'setStatus'])
    ->middleware('permission:support.ticket.respond')->name('tickets.status');
Route::get('/tickets/{ticket}/attachments/{message}', [TicketController::class, 'attachment'])
    ->middleware('permission:support.ticket.view')->name('tickets.attachment');

Route::get('/support/categories', [SupportSettingController::class, 'categories'])
    ->middleware('permission:support.sla.view')->name('support.categories');
Route::post('/support/categories', [SupportSettingController::class, 'storeCategory'])
    ->middleware('permission:support.sla.manage')->name('support.categories.store');
Route::post('/support/categories/{category}', [SupportSettingController::class, 'updateCategory'])
    ->middleware('permission:support.sla.manage')->name('support.categories.update');

Route::get('/support/sla-rules', [SupportSettingController::class, 'slaRules'])
    ->middleware('permission:support.sla.view')->name('support.sla-rules');
Route::post('/support/sla-rules', [SupportSettingController::class, 'storeSlaRule'])
    ->middleware('permission:support.sla.manage')->name('support.sla-rules.store');
Route::post('/support/sla-rules/{rule}', [SupportSettingController::class, 'updateSlaRule'])
    ->middleware('permission:support.sla.manage')->name('support.sla-rules.update');

Route::get('/support/report', [SupportReportController::class, 'index'])
    ->middleware('permission:support.report.view')->name('support.report');

Route::get('/requirements', [RequirementController::class, 'index'])
    ->middleware('permission:requirement.requirement.view')->name('requirements.index');
Route::post('/requirements', [RequirementController::class, 'store'])
    ->middleware('permission:requirement.requirement.create')->name('requirements.store');
Route::get('/requirements/{requirement}', [RequirementController::class, 'show'])
    ->middleware('permission:requirement.requirement.view')->name('requirements.show');
Route::post('/requirements/{requirement}/status', [RequirementController::class, 'setStatus'])
    ->middleware('permission:requirement.requirement.edit')->name('requirements.status');
Route::post('/requirements/{requirement}/estimate', [RequirementController::class, 'estimate'])
    ->middleware('permission:requirement.requirement.estimate')->name('requirements.estimate');
Route::post('/requirements/{requirement}/reject', [RequirementController::class, 'reject'])
    ->middleware('permission:requirement.requirement.edit')->name('requirements.reject');
/*
|--------------------------------------------------------------------------
| پنل مدیریت — پروژه‌ها و وظایف (فاز ۶)
|--------------------------------------------------------------------------
*/

Route::get('/projects', [ProjectController::class, 'index'])
    ->middleware('permission:project.project.view')->name('projects.index');
Route::get('/projects/create', [ProjectController::class, 'create'])
    ->middleware('permission:project.project.create')->name('projects.create');
Route::post('/projects', [ProjectController::class, 'store'])
    ->middleware('permission:project.project.create')->name('projects.store');
Route::get('/projects/{project}', [ProjectController::class, 'show'])
    ->middleware('permission:project.project.view')->name('projects.show');
Route::post('/projects/{project}/status', [ProjectController::class, 'setStatus'])
    ->middleware('permission:project.project.edit')->name('projects.status');
Route::post('/projects/{project}/members', [ProjectController::class, 'addMember'])
    ->middleware('permission:project.project.edit')->name('projects.members.add');
Route::post('/projects/{project}/members/{user}/remove', [ProjectController::class, 'removeMember'])
    ->middleware('permission:project.project.edit')->name('projects.members.remove');
Route::post('/projects/{project}/requirements', [ProjectController::class, 'attachRequirement'])
    ->middleware('permission:project.project.edit')->name('projects.requirements.attach');

Route::get('/tasks', [TaskController::class, 'index'])
    ->middleware('permission:task.task.view')->name('tasks.index');
Route::post('/tasks', [TaskController::class, 'store'])
    ->middleware('permission:task.task.create')->name('tasks.store');
Route::get('/tasks/{task}', [TaskController::class, 'show'])
    ->middleware('permission:task.task.view')->name('tasks.show');
Route::post('/tasks/{task}/assign', [TaskController::class, 'assign'])
    ->middleware('permission:task.task.edit')->name('tasks.assign');
Route::post('/tasks/{task}/status', [TaskController::class, 'setStatus'])
    ->middleware('permission:task.task.edit')->name('tasks.status');
Route::post('/tasks/{task}/request-approval', [TaskController::class, 'requestApproval'])
    ->middleware('permission:task.task.edit')->name('tasks.requestApproval');
Route::post('/tasks/{task}/approve', [TaskController::class, 'approve'])
    ->middleware('permission:task.task.approve')->name('tasks.approve');
Route::post('/tasks/{task}/progress', [TaskController::class, 'updateProgress'])
    ->middleware('permission:task.task.edit')->name('tasks.progress');
Route::post('/tasks/{task}/comments', [TaskController::class, 'comment'])
    ->middleware('permission:task.task.view')->name('tasks.comments.store');
Route::get('/tasks/{task}/attachments/{comment}', [TaskController::class, 'attachment'])
    ->middleware('permission:task.task.view')->name('tasks.attachment');

/*
| فاز ۷ — مالی و گزارش‌های مدیریتی (M09 + M10)
| append-only: مسیر حذف برای financial_transactions وجود ندارد (معیار پذیرش ۶).
*/
Route::get('/finance/categories', [FinanceCategoryController::class, 'index'])
    ->middleware('permission:finance.category.view')->name('finance.categories.index');
Route::post('/finance/categories', [FinanceCategoryController::class, 'store'])
    ->middleware('permission:finance.category.manage')->name('finance.categories.store');
Route::put('/finance/categories/{category}', [FinanceCategoryController::class, 'update'])
    ->middleware('permission:finance.category.manage')->name('finance.categories.update');
Route::post('/finance/categories/{category}/toggle', [FinanceCategoryController::class, 'toggle'])
    ->middleware('permission:finance.category.manage')->name('finance.categories.toggle');
Route::delete('/finance/categories/{category}', [FinanceCategoryController::class, 'destroy'])
    ->middleware('permission:finance.category.manage')->name('finance.categories.destroy');

Route::get('/finance/transactions', [FinanceTransactionController::class, 'index'])
    ->middleware('permission:finance.report.view')->name('finance.transactions.index');
Route::post('/finance/transactions', [FinanceTransactionController::class, 'store'])
    ->middleware('permission:finance.expense.create')->name('finance.transactions.store');
Route::put('/finance/transactions/{transaction}', [FinanceTransactionController::class, 'update'])
    ->middleware('permission:finance.expense.edit')->name('finance.transactions.update');

Route::get('/costs', [ProjectCostController::class, 'index'])
    ->middleware('permission:finance.expense.view')->name('costs.index');
Route::post('/costs', [ProjectCostController::class, 'store'])
    ->middleware('permission:finance.expense.create')->name('costs.store');
Route::put('/costs/{cost}', [ProjectCostController::class, 'update'])
    ->middleware('permission:finance.expense.edit')->name('costs.update');
Route::post('/costs/{cost}/approve', [ProjectCostController::class, 'approve'])
    ->middleware('permission:finance.expense.edit')->name('costs.approve');
Route::delete('/costs/{cost}', [ProjectCostController::class, 'destroy'])
    ->middleware('permission:finance.expense.edit')->name('costs.destroy');

Route::get('/finance/reports', [FinanceReportController::class, 'reports'])
    ->middleware('permission:finance.report.view')->name('finance.reports');
Route::get('/finance/reports/export', [FinanceReportController::class, 'export'])
    ->middleware('permission:finance.report.export')->name('finance.reports.export');

Route::get('/management-dashboard', [ManagementDashboardController::class, 'index'])
    ->middleware('permission:report.dashboard.view')->name('management-dashboard');

    });
});

/*
|--------------------------------------------------------------------------
| پنل مشتری — فقط داده خود (فاز ۵)
|--------------------------------------------------------------------------
*/

Route::prefix('portal')->middleware(['auth', 'active', 'permission:customer-portal.portal.access'])->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('portal.dashboard');
    Route::get('/orders', [PortalController::class, 'orders'])->name('portal.orders');
    Route::get('/contracts', [PortalController::class, 'contracts'])->name('portal.contracts');
    Route::get('/payments', [PortalController::class, 'payments'])->name('portal.payments');
    Route::get('/profile', [PortalController::class, 'profile'])->name('portal.profile');

    Route::get('/tickets', [PortalTicketController::class, 'index'])->name('portal.tickets.index');
    Route::get('/tickets/new', [PortalTicketController::class, 'create'])->name('portal.tickets.create');
    Route::post('/tickets', [PortalTicketController::class, 'store'])->name('portal.tickets.store');
    Route::get('/tickets/{ticket}', [PortalTicketController::class, 'show'])->name('portal.tickets.show');
    Route::post('/tickets/{ticket}/reply', [PortalTicketController::class, 'reply'])->name('portal.tickets.reply');
    Route::get('/tickets/{ticket}/attachments/{messageId}', [PortalTicketController::class, 'attachmentDownload'])
        ->name('portal.tickets.attachment');
    Route::post('/tickets/{ticket}/rate', [PortalTicketController::class, 'rate'])->name('portal.tickets.rate');

    Route::get('/requirements', [PortalRequirementController::class, 'index'])->name('portal.requirements.index');
    Route::get('/requirements/new', [PortalRequirementController::class, 'create'])->name('portal.requirements.create');
    Route::post('/requirements', [PortalRequirementController::class, 'store'])->name('portal.requirements.store');
    Route::get('/requirements/{requirement}', [PortalRequirementController::class, 'show'])->name('portal.requirements.show');
    Route::post('/requirements/{requirement}/approve', [PortalRequirementController::class, 'approve'])->name('portal.requirements.approve');

    Route::get('/projects', [PortalProjectController::class, 'index'])->name('portal.projects.index');
    Route::get('/projects/{project}', [PortalProjectController::class, 'show'])->name('portal.projects.show');
    Route::post('/projects/{project}/approve-delivery', [PortalProjectController::class, 'approveDelivery'])->name('portal.projects.approveDelivery');
    Route::post('/projects/{project}/feedback', [PortalProjectController::class, 'submitFeedback'])->name('portal.projects.feedback');
});
