<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketingApiController;
use App\Http\Controllers\PartnerAdminController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PublicMarketingController;
use App\Http\Controllers\SystemToolsController;
use App\Http\Controllers\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

// Ambons Systems Public Website (100% driven from Admin CMS DB)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/api/chat', [HomeController::class, 'storeChat'])->name('chat.store');
Route::post('/api/track', [MarketingApiController::class, 'track'])->name('marketing.track');

// Public SEO / GEO / Blog routes
Route::get('/robots.txt', [PublicMarketingController::class, 'robots']);
Route::get('/llms.txt', [PublicMarketingController::class, 'llms']);
Route::get('/sitemap.xml', [PublicMarketingController::class, 'sitemap']);
Route::get('/blog', [PublicMarketingController::class, 'blogIndex'])->name('blog.index');
Route::get('/blog/{slug}', [PublicMarketingController::class, 'blogShow'])->name('blog.show');

// Partner flow, step 1: public application form + status page
Route::get('/become-a-partner', [PartnerController::class, 'create'])->name('partner.create');
Route::post('/become-a-partner', [PartnerController::class, 'store'])->name('partner.store')->middleware('throttle:10,1');
Route::get('/partner/status/{token}', [PartnerController::class, 'status'])->name('partner.status');

// Partner applications review (admin session; must sit before the /admin/{any} catch-all)
Route::get('/admin/partners', [PartnerAdminController::class, 'index'])->name('admin.partners.index');
Route::get('/admin/partners/{partner}', [PartnerAdminController::class, 'show'])->whereNumber('partner')->name('admin.partners.show');
Route::get('/admin/partners/{partner}/id-file', [PartnerAdminController::class, 'idFile'])->whereNumber('partner')->name('admin.partners.id');
Route::post('/admin/partners/{partner}/{decision}', [PartnerAdminController::class, 'decide'])->whereNumber('partner')->whereIn('decision', ['approve', 'reject'])->name('admin.partners.decide');

// Ambons Admin Panel (Ambons + Marketing tabs, zero-reload AJAX)
Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
Route::get('/admin/marketing/{sub?}', [AdminController::class, 'index'])->name('admin.marketing');
Route::get('/admin/{any}', [AdminController::class, 'index'])->where('any', '.*');

Route::prefix('api/admin')->group(function () {
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [AdminController::class, 'logout']);
    Route::get('/profile', [AdminController::class, 'getProfile']);
    Route::put('/profile', [AdminController::class, 'updateProfile']);
    Route::post('/profile/avatar', [AdminController::class, 'uploadAvatar']);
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
