<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketingApiController;
use App\Http\Controllers\PartnerAdminController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PublicMarketingController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SystemToolsController;
use App\Http\Controllers\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

// Ambons Systems Public Website (100% driven from Admin CMS DB)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/store-demo/{path?}', [\App\Http\Controllers\DemoServeController::class, 'legacy'])->where('path', '[A-Za-z0-9._/-]*');
Route::get('/demo-themes/{product}/{theme}/{path?}', [\App\Http\Controllers\DemoServeController::class, 'theme'])->where(['product' => '[a-z0-9-]+', 'theme' => '[a-z0-9-]+', 'path' => '[A-Za-z0-9._/-]*']);
Route::get('/downloads/{download}', [\App\Http\Controllers\DownloadController::class, 'get'])->whereNumber('download')->middleware('throttle:20,10')->name('downloads.get');
Route::get('/demo/{product}', [\App\Http\Controllers\DemoServeController::class, 'product'])->where('product', '[a-z0-9-]+');
Route::get('/medical-store', function () {   // header and footer "Medical store website" link: our own demo store
    $s = \App\Services\DemoStore::sync();

    return redirect()->away($s && $s->plan_id ? \App\Services\Tenancy::url($s) : url('/demo/medical-store'));
});
Route::post('/api/chat', [HomeController::class, 'storeChat'])->name('chat.store');
Route::post('/api/track', [MarketingApiController::class, 'track'])->name('marketing.track');
Route::post('/api/track/fp', [MarketingApiController::class, 'fingerprint'])->middleware('throttle:30,1')->name('marketing.fp');

// Public SEO / GEO / Blog routes
Route::get('/robots.txt', [PublicMarketingController::class, 'robots']);
Route::get('/llms.txt', [PublicMarketingController::class, 'llms']);
Route::get('/sitemap.xml', [PublicMarketingController::class, 'sitemap']);
Route::get('/blog', [PublicMarketingController::class, 'blogIndex'])->name('blog.index');
Route::get('/products/{slug}', function (string $slug) {
    $product = \App\Services\Products::all()->firstWhere('slug', $slug);
    abort_unless($product, 404);

    return view('website.product', ['product' => $product, 'site' => \Database\Seeders\AmbonsCmsSeeder::ensureSeeded(), 'marketing' => \App\Models\MarketingSetting::getMap()]);
})->name('products.show');
Route::get('/blog/{slug}', [PublicMarketingController::class, 'blogShow'])->name('blog.show');

// Partner flow, step 1: public application form + status page
Route::get('/become-a-partner', [PartnerController::class, 'create'])->name('partner.create');
Route::post('/become-a-partner', [PartnerController::class, 'store'])->name('partner.store')->middleware('throttle:10,1');
Route::post('/become-a-partner/code', [PartnerController::class, 'requestOtp'])->name('partner.otp.request')->middleware('throttle:partner-otp');
Route::post('/become-a-partner/verify', [PartnerController::class, 'verifyOtp'])->name('partner.otp.verify')->middleware('throttle:30,60');
Route::get('/q/{code}', [\App\Http\Controllers\StoreQrController::class, 'scan'])->where('code', '[a-z0-9]{10}')->middleware('throttle:120,1');
Route::get('/login', [\App\Http\Controllers\PartnerAuthController::class, 'loginPage'])->name('partner.login');
Route::redirect('/partner/login', '/login', 301);
Route::post('/login/code', [\App\Http\Controllers\PartnerAuthController::class, 'sendCode'])->middleware('throttle:partner-otp');
Route::post('/login/verify', [\App\Http\Controllers\PartnerAuthController::class, 'verify'])->middleware('throttle:30,60');
Route::post('/login/password', [\App\Http\Controllers\PartnerAuthController::class, 'password'])->middleware('throttle:20,10,store-password');
Route::controller(\App\Http\Controllers\StoreAccountController::class)->group(function () {
    Route::get('/store/account', 'show')->name('store.account');
    Route::post('/store/account/password', 'password')->middleware('throttle:10,10,store-account')->name('store.account.password');
    Route::post('/store/account/two-factor', 'twoFactor')->middleware('throttle:10,10,store-2fa')->name('store.account.two-factor');
});
Route::redirect('/signup', '/signup/store')->name('signup');   // partners sign up via /become-a-partner only
Route::get('/signup/store', [\App\Http\Controllers\StoreSignupController::class, 'create'])->name('store.signup');
Route::post('/signup/store/code', [\App\Http\Controllers\StoreSignupController::class, 'requestOtp'])->middleware('throttle:partner-otp');
Route::post('/signup/store/verify', [\App\Http\Controllers\StoreSignupController::class, 'verifyOtp'])->middleware('throttle:30,60');
Route::post('/signup/store', [\App\Http\Controllers\StoreSignupController::class, 'store'])->middleware('throttle:10,1');
Route::controller(\App\Http\Controllers\StoreSupportController::class)->group(function () {
    Route::get('/store/support', 'show')->name('store.support');
    Route::post('/store/support/run', 'run')->middleware('throttle:30,1,support-run')->name('store.support.run');
});
Route::get('/support', [\App\Http\Controllers\SupportController::class, 'page']);
Route::post('/support/login/code', [\App\Http\Controllers\SupportController::class, 'code'])->middleware('throttle:partner-otp');
Route::post('/support/login/verify', [\App\Http\Controllers\SupportController::class, 'verify'])->middleware('throttle:30,60');
Route::post('/support/logout', [\App\Http\Controllers\SupportController::class, 'logout']);
// the help desk for support staff: the same controller as the admin's, without delete, bot or staff settings
Route::prefix('api/support/help')->middleware(\App\Http\Middleware\RequireStaff::class)->controller(\App\Http\Controllers\HelpAdminController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/file/{message}', 'file')->whereNumber('message');
    Route::post('/tickets/{ticket}/reply', 'reply')->whereNumber('ticket');
    Route::post('/tickets/{ticket}/close', 'close')->whereNumber('ticket');
    Route::post('/tickets/{ticket}/ask', 'ask')->whereNumber('ticket');
    Route::post('/tickets/{ticket}/flag', 'flag')->whereNumber('ticket');
    Route::post('/stores/{store}/run', 'run')->whereNumber('store')->middleware('throttle:30,1,desk-run');
    Route::post('/stores/{store}/open', 'open')->whereNumber('store');
});
Route::get('/store/owner-login', [\App\Http\Controllers\PartnerAuthController::class, 'storeLogin']);
Route::post('/store/admin-address', [\App\Http\Controllers\StoreDashboardController::class, 'adminAddress'])->middleware('throttle:10,1,admin-address')->name('store.admin-address');
Route::get('/store/dashboard', [\App\Http\Controllers\StoreDashboardController::class, 'show'])->name('store.dashboard');
Route::get('/media/person/{kind}/{id}', [\App\Http\Controllers\PersonPhotoController::class, 'show'])->whereNumber('id')->whereIn('kind', ['pharmacist', 'review', 'admin'])->name('person.photo');
Route::get('/store/themes', [\App\Http\Controllers\StoreThemeController::class, 'show'])->name('store.themes');
Route::post('/store/pay', [\App\Http\Controllers\StorePaymentController::class, 'submit'])->middleware('throttle:10,10,store-pay')->name('store.pay');
Route::post('/store/doctors', [\App\Http\Controllers\StorePosController::class, 'doctors'])->middleware('throttle:30,1,doctors')->name('store.doctors');
Route::post('/store/site-extras', [\App\Http\Controllers\StoreDashboardController::class, 'siteExtras'])->middleware('throttle:20,1,site-extras')->name('store.site-extras');
Route::post('/store/themes', [\App\Http\Controllers\StoreThemeController::class, 'apply'])->middleware('throttle:30,1')->name('store.themes.apply');
Route::get('/store/themes/preview/{theme?}', [\App\Http\Controllers\DemoServeController::class, 'preview'])->whereNumber('theme')->name('store.themes.preview');
Route::get('/store/stock/export', [\App\Http\Controllers\StoreStockController::class, 'export'])->name('store.stock.export');
Route::get('/store/stock/print', [\App\Http\Controllers\StoreStockController::class, 'print'])->name('store.stock.print');
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/store/licences', [\App\Http\Controllers\StoreLicenceController::class, 'addLicence'])->name('store.licences.add');
    Route::delete('/store/licences/{index}', [\App\Http\Controllers\StoreLicenceController::class, 'removeLicence'])->whereNumber('index')->name('store.licences.remove');
    Route::put('/store/licences/{index}', [\App\Http\Controllers\StoreLicenceController::class, 'updateLicence'])->whereNumber('index')->name('store.licences.update');
    Route::put('/store/pharmacists/{id}', [\App\Http\Controllers\StoreLicenceController::class, 'updatePharmacist'])->where('id', '[a-z0-9]+')->name('store.pharmacists.update');
    Route::post('/store/pharmacists', [\App\Http\Controllers\StoreLicenceController::class, 'addPharmacist'])->name('store.pharmacists.add');
    Route::delete('/store/pharmacists/{id}', [\App\Http\Controllers\StoreLicenceController::class, 'removePharmacist'])->where('id', '[a-z0-9]+')->name('store.pharmacists.remove');
});
Route::get('/store/licence-picture/{kind}', [\App\Http\Controllers\StoreLicenceController::class, 'picture'])->where('kind', 'drug|pharmacy|p-[a-z0-9]+')->name('store.licences.picture');
Route::get('/store/stock', [\App\Http\Controllers\StoreStockController::class, 'show'])->name('store.stock');
Route::post('/store/stock/{product?}', [\App\Http\Controllers\StoreStockController::class, 'save'])->whereNumber('product')->middleware('throttle:120,1')->name('store.stock.save');
Route::delete('/store/stock/{product}', [\App\Http\Controllers\StoreStockController::class, 'destroy'])->whereNumber('product')->middleware('throttle:120,1')->name('store.stock.delete');
Route::post('/store/stock/import', [\App\Http\Controllers\StoreStockController::class, 'import'])->middleware('throttle:20,1,stock-import')->name('store.stock.import');
Route::post('/store/stock/{product}/quantity', [\App\Http\Controllers\StoreStockController::class, 'quantity'])->whereNumber('product')->middleware('throttle:240,1,stock-qty')->name('store.stock.quantity');
Route::get('/store/billing', [\App\Http\Controllers\StorePosController::class, 'billing'])->name('store.billing');
Route::post('/store/billing', [\App\Http\Controllers\StorePosController::class, 'save'])->middleware('throttle:120,1,store-bill')->name('store.billing.save');
Route::get('/store/bills', [\App\Http\Controllers\StorePosController::class, 'bills'])->name('store.bills');
Route::get('/store/bills/{bill}', [\App\Http\Controllers\StorePosController::class, 'bill'])->whereNumber('bill')->name('store.bills.show');
Route::get('/store/alerts', [\App\Http\Controllers\StorePosController::class, 'alerts'])->name('store.alerts');
Route::get('/store/app', [\App\Http\Controllers\StorePosController::class, 'app'])->name('store.app');
Route::get('/store/setup', [\App\Http\Controllers\StoreSetupController::class, 'show'])->name('store.setup');
Route::post('/store/setup', [\App\Http\Controllers\StoreSetupController::class, 'save'])->middleware('throttle:20,1');
Route::get('/store/help', [\App\Http\Controllers\StoreHelpController::class, 'show'])->middleware('throttle:60,1,help-read');
Route::post('/store/help', [\App\Http\Controllers\StoreHelpController::class, 'send'])->middleware('throttle:20,1,help-send');
Route::post('/store/help/permission', [\App\Http\Controllers\StoreHelpController::class, 'permission'])->middleware('throttle:20,1,help-permission');
Route::get('/store/help/file/{message}', [\App\Http\Controllers\StoreHelpController::class, 'file'])->whereNumber('message')->middleware('throttle:60,1,help-file');
Route::post('/store/trial', [\App\Http\Controllers\StoreDashboardController::class, 'startTrial'])->name('store.trial');
Route::post('/store/plan', [\App\Http\Controllers\StoreDashboardController::class, 'choosePlan'])->name('store.plan');
Route::get('/partner/test-login/{testUser}', [\App\Http\Controllers\PartnerAuthController::class, 'testLogin'])->whereNumber('testUser');
Route::get('/user-policy', [\App\Http\Controllers\UserPolicyController::class, 'show'])->name('user.policy');
Route::get('/partner-terms', [\App\Http\Controllers\PartnerTermsController::class, 'show'])->name('partner.terms');
Route::get('/partner/account', [\App\Http\Controllers\PartnerAuthController::class, 'account'])->name('partner.account');
Route::post('/partner/logout', [\App\Http\Controllers\PartnerAuthController::class, 'logout'])->name('partner.logout');
Route::get('/partner/status/{token}', [PartnerController::class, 'status'])->middleware('throttle:30,1')->name('partner.status');

// Private partner ID file (admin session; must sit before the /admin/{any} catch-all)
Route::get('/admin/partners/{partner}/id-file/{doc?}', [PartnerAdminController::class, 'idFile'])->middleware(\App\Http\Middleware\RequireAdmin::class)->whereNumber('partner')->whereIn('doc', ['aadhaar', 'aadhaar_back', 'dl', 'dl_back', 'selfie'])->name('admin.partners.id');

// Ambons Admin Panel (Ambons + Marketing tabs, zero-reload AJAX)
Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
Route::get('/admin/marketing/{sub?}', [AdminController::class, 'index'])->name('admin.marketing');
Route::get('/admin/{any}', [AdminController::class, 'index'])->where('any', '.*');

Route::prefix('api/admin')->middleware(\App\Http\Middleware\RequireAdmin::class)->group(function () {
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:admin-login')->withoutMiddleware(\App\Http\Middleware\RequireAdmin::class);
    Route::post('/login/2fa', [\App\Http\Controllers\AdminTwoFactorController::class, 'challenge'])->withoutMiddleware(\App\Http\Middleware\RequireAdmin::class);
    Route::prefix('2fa')->middleware('throttle:20,1')->controller(\App\Http\Controllers\AdminTwoFactorController::class)->group(function () {
        Route::get('/', 'show');
        Route::post('/setup', 'setup');
        Route::post('/confirm', 'confirm');
        Route::post('/enable', 'enable');
        Route::post('/disable', 'disable');
        Route::post('/recovery', 'recovery');
        Route::post('/reset', 'reset');
        Route::post('/devices/forget', 'forgetDevices');
    });
    Route::post('/logout', [AdminController::class, 'logout']);
    Route::get('/profile', [AdminController::class, 'getProfile']);
    Route::put('/profile', [AdminController::class, 'updateProfile']);
    Route::post('/profile/avatar', [AdminController::class, 'uploadAvatar']);
    Route::get('/partners', [PartnerAdminController::class, 'list']);
    Route::get('/partners/test-applications', [PartnerAdminController::class, 'testApplications']);
    Route::delete('/partners/test-applications', [PartnerAdminController::class, 'cleanTestApplications']);
    Route::delete('/marketing/visitors', [\App\Http\Controllers\MarketingApiController::class, 'visitorsClean']);
    Route::get('/stores-list', [\App\Http\Controllers\StoreListController::class, 'index']);
    Route::post('/stores-list', [\App\Http\Controllers\StoreListController::class, 'save']);
    Route::put('/stores-list/{store}', [\App\Http\Controllers\StoreListController::class, 'save'])->whereNumber('store');
    Route::delete('/stores-list/{store}', [\App\Http\Controllers\StoreListController::class, 'destroy'])->whereNumber('store');
    Route::put('/stores-list/{store}/domain', [\App\Http\Controllers\StoreListController::class, 'domain'])->whereNumber('store');
    Route::get('/partners/terms', [\App\Http\Controllers\PartnerTermsController::class, 'adminShow']);
    Route::put('/partners/terms', [\App\Http\Controllers\PartnerTermsController::class, 'adminSave']);
    Route::get('/user-policy', [\App\Http\Controllers\UserPolicyController::class, 'adminShow']);
    Route::put('/user-policy', [\App\Http\Controllers\UserPolicyController::class, 'adminSave']);
    Route::get('/partners/otp-settings', [PartnerAdminController::class, 'otpSettings']);
    Route::post('/partners/otp-test-email', [PartnerAdminController::class, 'sendOtpTestEmail']);
    Route::put('/partners/otp-settings', [PartnerAdminController::class, 'saveOtpSettings']);
    Route::get('/help', [\App\Http\Controllers\HelpAdminController::class, 'index']);
    Route::get('/help/file/{message}', [\App\Http\Controllers\HelpAdminController::class, 'file'])->whereNumber('message');
    Route::post('/help/tickets/{ticket}/reply', [\App\Http\Controllers\HelpAdminController::class, 'reply'])->whereNumber('ticket');
    Route::post('/help/tickets/{ticket}/close', [\App\Http\Controllers\HelpAdminController::class, 'close'])->whereNumber('ticket');
    Route::post('/help/tickets/{ticket}/ask', [\App\Http\Controllers\HelpAdminController::class, 'ask'])->whereNumber('ticket');
    Route::post('/help/tickets/{ticket}/flag', [\App\Http\Controllers\HelpAdminController::class, 'flag'])->whereNumber('ticket');
    Route::delete('/help/tickets/{ticket}', [\App\Http\Controllers\HelpAdminController::class, 'destroy'])->whereNumber('ticket');
    Route::post('/help/stores/{store}/run', [\App\Http\Controllers\HelpAdminController::class, 'run'])->whereNumber('store');
    Route::post('/help/stores/{store}/open', [\App\Http\Controllers\HelpAdminController::class, 'open'])->whereNumber('store');
    Route::put('/help/stores/{store}/terminal', [\App\Http\Controllers\HelpAdminController::class, 'terminalSwitch'])->whereNumber('store');
    Route::get('/help/bot', [\App\Http\Controllers\HelpAdminController::class, 'botShow']);
    Route::put('/help/bot', [\App\Http\Controllers\HelpAdminController::class, 'botSave']);
    Route::post('/help/bot/test', [\App\Http\Controllers\HelpAdminController::class, 'botTest'])->middleware('throttle:20,1,bot-test');
    Route::get('/support-staff', [\App\Http\Controllers\SupportController::class, 'index']);
    Route::post('/support-staff', [\App\Http\Controllers\SupportController::class, 'save']);
    Route::put('/support-staff/{staff}', [\App\Http\Controllers\SupportController::class, 'save'])->whereNumber('staff');
    Route::delete('/support-staff/{staff}', [\App\Http\Controllers\SupportController::class, 'destroy'])->whereNumber('staff');
    Route::get('/security', [\App\Http\Controllers\SecurityAdminController::class, 'index']);
    Route::get('/security/summary', [\App\Http\Controllers\SecurityAdminController::class, 'summary']);
    Route::post('/security/block', [\App\Http\Controllers\SecurityAdminController::class, 'block']);
    Route::delete('/security/block/{id}', [\App\Http\Controllers\SecurityAdminController::class, 'unblock'])->whereNumber('id');
    Route::get('/system-health', [\App\Http\Controllers\SecurityAdminController::class, 'health']);
    Route::post('/system-health/clean', [\App\Http\Controllers\SecurityAdminController::class, 'clean']);
    Route::get('/login-limits', [\App\Http\Controllers\LoginLimitController::class, 'show']);
    Route::put('/login-limits', [\App\Http\Controllers\LoginLimitController::class, 'save']);
    Route::get('/store-qrs', [\App\Http\Controllers\StoreQrController::class, 'index']);
    Route::post('/store-qrs', [\App\Http\Controllers\StoreQrController::class, 'create']);
    Route::put('/store-qrs/{qr}/active', [\App\Http\Controllers\StoreQrController::class, 'setActive'])->whereNumber('qr');
    Route::get('/plans', [\App\Http\Controllers\PlanAdminController::class, 'index']);
    Route::post('/plans', [\App\Http\Controllers\PlanAdminController::class, 'store']);
    Route::put('/plans/{plan}', [\App\Http\Controllers\PlanAdminController::class, 'update'])->whereNumber('plan');
    Route::put('/plans/{plan}/active', [\App\Http\Controllers\PlanAdminController::class, 'setActive'])->whereNumber('plan');
    Route::put('/plans/{plan}/features/{feature}', [\App\Http\Controllers\PlanAdminController::class, 'setFeature'])->whereNumber('plan')->whereNumber('feature');
    Route::post('/plans/{plan}/duplicate', [\App\Http\Controllers\PlanAdminController::class, 'duplicate'])->whereNumber('plan');
    Route::delete('/plans/{plan}', [\App\Http\Controllers\PlanAdminController::class, 'destroy'])->whereNumber('plan');
    Route::post('/plan-features', [\App\Http\Controllers\PlanAdminController::class, 'addFeature']);
    Route::put('/plan-features/{feature}', [\App\Http\Controllers\PlanAdminController::class, 'updateFeature'])->whereNumber('feature');
    Route::delete('/plan-features/{feature}', [\App\Http\Controllers\PlanAdminController::class, 'deleteFeature'])->whereNumber('feature');
    Route::get('/cloudinary', [\App\Http\Controllers\CloudinaryAdminController::class, 'show']);
    Route::put('/cloudinary', [\App\Http\Controllers\CloudinaryAdminController::class, 'save']);
    Route::post('/cloudinary/test', [\App\Http\Controllers\CloudinaryAdminController::class, 'test']);
    Route::post('/plan-payments/{payment}/{action}', [\App\Http\Controllers\PlanAdminController::class, 'paymentAction'])->whereNumber('payment')->whereIn('action', ['approve', 'reject']);
    Route::get('/plan-payments/{payment}/screenshot', [\App\Http\Controllers\PlanAdminController::class, 'screenshot'])->whereNumber('payment');
    Route::post('/plan-payment', [\App\Http\Controllers\PlanAdminController::class, 'savePayment']);
    Route::post('/plan-stores/{store}/{action}', [\App\Http\Controllers\PlanAdminController::class, 'storeAction'])->whereNumber('store')->whereIn('action', ['paid', 'approve', 'reject']);
    Route::get('/partners/mail-template', [\App\Http\Controllers\MailTemplateAdminController::class, 'show']);
    Route::put('/partners/mail-template', [\App\Http\Controllers\MailTemplateAdminController::class, 'save']);
    Route::post('/partners/mail-template/reset', [\App\Http\Controllers\MailTemplateAdminController::class, 'reset']);
    Route::post('/partners/mail-template/logo', [\App\Http\Controllers\MailTemplateAdminController::class, 'logo']);
    Route::post('/partners/mail-template/test', [\App\Http\Controllers\MailTemplateAdminController::class, 'test']);
    Route::post('/partners/mail-template/preview', [\App\Http\Controllers\MailTemplateAdminController::class, 'preview']);
    Route::get('/partners/test-users', [\App\Http\Controllers\TestUserAdminController::class, 'index']);
    Route::post('/partners/test-users', [\App\Http\Controllers\TestUserAdminController::class, 'store']);
    Route::put('/partners/test-users/{testUser}', [\App\Http\Controllers\TestUserAdminController::class, 'update'])->whereNumber('testUser');
    Route::delete('/partners/test-users/{testUser}', [\App\Http\Controllers\TestUserAdminController::class, 'destroy'])->whereNumber('testUser');
    Route::get('/partners/reasons', [PartnerAdminController::class, 'reasons']);
    Route::post('/partners/reasons', [PartnerAdminController::class, 'addReason']);
    Route::post('/partners/reasons/reorder', [PartnerAdminController::class, 'reorderReasons']);
    Route::put('/partners/reasons/{reason}', [PartnerAdminController::class, 'updateReason'])->whereNumber('reason');
    Route::delete('/partners/reasons/{reason}', [PartnerAdminController::class, 'deleteReason'])->whereNumber('reason');
    Route::put('/partners/prefs', [PartnerAdminController::class, 'savePrefs']);
    Route::post('/partners/{partner}/seen', [PartnerAdminController::class, 'seen'])->whereNumber('partner');
    Route::post('/partners/{partner}/lock', [PartnerAdminController::class, 'lock'])->whereNumber('partner');
    Route::post('/partners/{partner}/update', [PartnerAdminController::class, 'update'])->whereNumber('partner');
    Route::delete('/partners/{partner}', [PartnerAdminController::class, 'destroy'])->whereNumber('partner');
    Route::post('/partners/{partner}/{decision}', [PartnerAdminController::class, 'decide'])->whereNumber('partner')->whereIn('decision', ['approve', 'reject']);
    Route::get('/content', [AdminController::class, 'getContent']);
    Route::put('/content/{section}', [AdminController::class, 'updateSection']);
    Route::post('/content/reset', [AdminController::class, 'resetContent']);
    Route::patch('/leads/{lead}', [AdminController::class, 'updateLeadStatus']);
    Route::delete('/leads/{lead}', [AdminController::class, 'destroyLead']);
    Route::post('/media', [AdminController::class, 'uploadMedia']);
    Route::delete('/media/{type}', [AdminController::class, 'deleteMedia']);
    Route::post('/pages', [AdminController::class, 'savePage']);
    Route::patch('/pages/{customPage}', [AdminController::class, 'togglePage']);
    Route::delete('/pages/{customPage}', [AdminController::class, 'destroyPage']);
    Route::get('/ai-bot', [MarketingApiController::class, 'getAiBotConfig']);
    Route::put('/ai-bot', [MarketingApiController::class, 'saveAiBotConfig']);
    Route::post('/ai-bot/upload-knowledge', [MarketingApiController::class, 'uploadAiKnowledgeFile']);
    Route::get('/system/status', [SystemToolsController::class, 'status']);
    Route::put('/system/terminal-toggle', [SystemToolsController::class, 'toggleTerminal']);
    Route::post('/system/terminal', [SystemToolsController::class, 'runTerminal']);

    // Marketing Module AJAX APIs
    Route::prefix('marketing')->group(function () {
        Route::get('/analytics', [MarketingApiController::class, 'analytics']);
        Route::get('/downloads', [\App\Http\Controllers\DownloadController::class, 'index']);
        Route::post('/downloads', [\App\Http\Controllers\DownloadController::class, 'store']);
        Route::put('/downloads/{download}', [\App\Http\Controllers\DownloadController::class, 'update'])->whereNumber('download');
        Route::post('/downloads/{download}/merge', [\App\Http\Controllers\DownloadController::class, 'merge'])->whereNumber('download');
        Route::delete('/downloads/{download}', [\App\Http\Controllers\DownloadController::class, 'destroy'])->whereNumber('download');
        Route::get('/demos', [\App\Http\Controllers\DemoAdminController::class, 'index']);
        Route::post('/demos/products', [\App\Http\Controllers\DemoAdminController::class, 'addProduct']);
        Route::put('/demos/products/{product}', [\App\Http\Controllers\DemoAdminController::class, 'updateProduct'])->whereNumber('product');
        Route::post('/demos/products/{product}/themes', [\App\Http\Controllers\DemoAdminController::class, 'addTheme'])->whereNumber('product');
        Route::put('/demos/themes/{theme}', [\App\Http\Controllers\DemoAdminController::class, 'updateTheme'])->whereNumber('theme');
        Route::put('/demos/themes/{theme}/palette', [\App\Http\Controllers\DemoAdminController::class, 'savePalette'])->whereNumber('theme');
        Route::delete('/demos/themes/{theme}', [\App\Http\Controllers\DemoAdminController::class, 'deleteTheme'])->whereNumber('theme');
        Route::get('/traffic-sources', [MarketingApiController::class, 'trafficSources']);
        Route::get('/visitors', [MarketingApiController::class, 'visitors']);
        Route::get('/traffic-quality', [MarketingApiController::class, 'trafficQuality']);
        Route::prefix('seo')->group(function () {
            Route::get('/overview', [SeoController::class, 'overview']);
            Route::post('/audit', [SeoController::class, 'audit']);
            Route::post('/page', [SeoController::class, 'savePage']);
            Route::post('/slug', [SeoController::class, 'slug']);
            Route::put('/entity', [SeoController::class, 'saveEntity']);
            Route::get('/nap', [SeoController::class, 'nap']);
            Route::put('/faqs', [SeoController::class, 'saveFaqs']);
            Route::get('/llms', [SeoController::class, 'llms']);
            Route::post('/robots-ai', [SeoController::class, 'robotsAi']);
            Route::post('/sitemap', [SeoController::class, 'sitemap']);
            Route::post('/indexnow', [SeoController::class, 'indexNow']);
            Route::post('/local-pages', [SeoController::class, 'bulkLocal']);
        });
        Route::get('/visitors/{visitorId}', [MarketingApiController::class, 'visitorShow'])->where('visitorId', '[A-Za-z0-9_-]+');
        Route::get('/settings', [MarketingApiController::class, 'settings']);
        Route::put('/settings', [MarketingApiController::class, 'saveSettings']);
        Route::post('/verification-file', [MarketingApiController::class, 'uploadVerificationFile']);
        Route::post('/seo-pages', [MarketingApiController::class, 'saveSeoPage']);
        Route::delete('/seo-pages/{seoPage}', [MarketingApiController::class, 'deleteSeoPage']);
        Route::post('/pseo-pages', [MarketingApiController::class, 'savePseoPage']);
        Route::delete('/pseo-pages/{pseoPage}', [MarketingApiController::class, 'deletePseoPage']);
        Route::post('/sitemap/generate', [MarketingApiController::class, 'generateSitemap']);

        Route::get('/blogs', [MarketingApiController::class, 'blogs']);
        Route::post('/blogs', [MarketingApiController::class, 'saveBlog']);
        Route::post('/blogs/ai-draft', [MarketingApiController::class, 'aiBlogDraft'])->middleware('throttle:10,1,blog-ai');
        Route::post('/blogs/upload-image', [MarketingApiController::class, 'uploadBlogImage']);
        Route::delete('/blogs/{blog}', [MarketingApiController::class, 'deleteBlog']);

        Route::get('/whatsapp', [MarketingApiController::class, 'whatsapp']);
        Route::post('/whatsapp/templates', [MarketingApiController::class, 'saveWhatsappTemplate']);
        Route::delete('/whatsapp/templates/{template}', [MarketingApiController::class, 'deleteWhatsappTemplate']);
        Route::post('/whatsapp/templates/{template}/click', [MarketingApiController::class, 'logWhatsappClick']);
        Route::get('/whatsapp/inbox', [MarketingApiController::class, 'whatsappInbox']);
        Route::get('/whatsapp/conversations/{conversation}/messages', [MarketingApiController::class, 'whatsappMessages']);
        Route::post('/whatsapp/conversations/{conversation}/reply', [MarketingApiController::class, 'whatsappReply']);
        Route::post('/whatsapp/conversations/start', [MarketingApiController::class, 'whatsappStartChat']);
        Route::post('/whatsapp/auto-replies', [MarketingApiController::class, 'saveWhatsappAutoReply']);
        Route::patch('/whatsapp/auto-replies/{autoReply}', [MarketingApiController::class, 'toggleWhatsappAutoReply']);
        Route::delete('/whatsapp/auto-replies/{autoReply}', [MarketingApiController::class, 'deleteWhatsappAutoReply']);

        Route::get('/email', [MarketingApiController::class, 'email']);
        Route::get('/email/inbox', [MarketingApiController::class, 'emailInbox']);
        Route::post('/email/inbox/send', [MarketingApiController::class, 'sendDirectEmail']);
        Route::post('/email/inbox/sync-imap', [MarketingApiController::class, 'syncImapInbox']);
        Route::patch('/email/inbox/{emailMessage}/read', [MarketingApiController::class, 'markEmailRead']);
        Route::delete('/email/inbox/{emailMessage}', [MarketingApiController::class, 'deleteEmailMessage']);
        Route::post('/email/upload-logo', [MarketingApiController::class, 'uploadEmailLogo']);
        Route::post('/email/templates', [MarketingApiController::class, 'saveEmailTemplate']);
        Route::delete('/email/templates/{template}', [MarketingApiController::class, 'deleteEmailTemplate']);
        Route::post('/email/subscribers', [MarketingApiController::class, 'addSubscriber']);
        Route::delete('/email/subscribers/{subscriber}', [MarketingApiController::class, 'deleteSubscriber']);
        Route::post('/email/send-campaign', [MarketingApiController::class, 'sendCampaign']);

        Route::get('/brands', [MarketingApiController::class, 'brands']);
        Route::post('/brands', [MarketingApiController::class, 'saveBrand']);
        Route::patch('/brands/{brandLogo}', [MarketingApiController::class, 'updateBrand']);
        Route::delete('/brands/{brandLogo}', [MarketingApiController::class, 'deleteBrand']);

        Route::get('/reviews', [MarketingApiController::class, 'reviews']);
        Route::post('/reviews', [MarketingApiController::class, 'saveReview']);
        Route::patch('/reviews/{review}', [MarketingApiController::class, 'updateReview']);
        Route::delete('/reviews/{review}', [MarketingApiController::class, 'deleteReview']);
    });
});

// 24/7 Meta WhatsApp Cloud API Webhook & Inbound Email Webhook (CSRF-exempt)
Route::get('/api/webhook/whatsapp', [WhatsappWebhookController::class, 'verify']);
Route::post('/api/webhook/whatsapp', [WhatsappWebhookController::class, 'receive']);
Route::post('/api/webhook/email', [MarketingApiController::class, 'receiveInboundEmailWebhook']);

// Programmatic SEO (pSEO) landing page route (matched last so it never conflicts with core routes)
Route::get('/{slug}', [PublicMarketingController::class, 'pseoShow'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('pseo.show');
