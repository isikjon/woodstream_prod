<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\AntiqueController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DesignersController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\OnlineController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\OldProductController;
use App\Http\Controllers\OldBlogController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ModalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PoliticsController;
use App\Http\Controllers\OfertaController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\CropImageController;
use App\Http\Controllers\DownloadOriginalImageController;
use App\Http\Controllers\GalleryAutoSaveController;

Route::post('/admin/watermark-settings/save', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'scale' => 'required|numeric|min:0.1|max:1.0',
        'opacity' => 'required|integer|min:0|max:100',
        'enabled' => 'required|boolean',
    ]);
    \App\Filament\Pages\WatermarkSettings::saveSettings($data);
    return response()->json(['success' => true]);
})->middleware('auth')->name('watermark.settings.save');

Route::post('/admin/crop-image/upload', [CropImageController::class, 'uploadCroppedImage'])
    ->middleware('auth')
    ->name('crop.upload');

Route::post('/admin/crop-image/upload-direct', [CropImageController::class, 'uploadDirect'])
    ->middleware('auth')
    ->name('crop.upload.direct');

Route::post('/admin/products/{id}/add-gallery-image', [GalleryAutoSaveController::class, 'addImage'])
    ->middleware('auth')
    ->name('product.gallery.add');

Route::delete('/admin/products/{id}/delete-avatar', [GalleryAutoSaveController::class, 'deleteAvatar'])
    ->middleware('auth')
    ->name('product.avatar.delete');

Route::delete('/admin/products/{id}/delete-gallery-image', [GalleryAutoSaveController::class, 'deleteImage'])
    ->middleware('auth')
    ->name('product.gallery.delete');

Route::post('/admin/products/{id}/set-main-image', [GalleryAutoSaveController::class, 'setMainImage'])
    ->middleware('auth')
    ->name('product.gallery.setMain');

Route::post('/admin/products/{id}/reorder-images', [GalleryAutoSaveController::class, 'reorderImages'])
    ->middleware('auth')
    ->name('product.gallery.reorder');

Route::get('/admin/old-products/{id}/download-original-avatar', [DownloadOriginalImageController::class, 'downloadAvatar'])
    ->middleware('auth')
    ->name('product.download.original.avatar');

Route::get('/admin/old-products/{id}/download-original-image/{index}', [DownloadOriginalImageController::class, 'downloadGalleryImage'])
    ->middleware('auth')
    ->name('product.download.original.image');

Route::get('/admin/old-products/{id}/download-original-by-path', [DownloadOriginalImageController::class, 'downloadByPath'])
    ->middleware('auth')
    ->name('product.download.original.by.path');

Route::get('/admin/old-products/download-originals-zip', [DownloadOriginalImageController::class, 'downloadOriginalsZip'])
    ->middleware('auth')
    ->name('admin.download.product.originals.zip');

Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
Route::get('/auth/check', [AuthController::class, 'checkAuth'])->name('auth.check');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/api/weekly-products/load-more', function (\Illuminate\Http\Request $request) {
    app()->instance('image_context', 'home');
    $offset = (int) $request->input('offset', 8);
    $limit = (int) $request->input('limit', config('products.load_more_batch', 9));

    $products = \App\Models\OldProduct::where('availability', '!=', 9)
        ->where('availability', '!=', 5)
        ->where('online', 1)
        ->orderByRaw('CASE WHEN manual_priority IS NOT NULL THEN 0 ELSE 1 END')
        ->orderBy('manual_priority', 'desc')
        ->orderBy('created_at', 'desc')
        ->orderBy('id', 'desc')
        ->offset($offset)
        ->limit($limit)
        ->get();

    $html = '';
    foreach ($products as $product) {
        $html .= view('home.partials.weekly-product', ['product' => $product])->render();
    }

    return response()->json([
        'success' => true,
        'html' => $html,
        'count' => $products->count(),
        'hasMore' => $products->count() >= $limit,
    ]);
})->name('weekly.products.load-more');

Route::get('/search/autocomplete', [SearchController::class, 'autocomplete'])->name('search.autocomplete');
Route::post('/search/log-click', [SearchController::class, 'logClick'])->name('search.log-click');
Route::get('/search/popular', [SearchController::class, 'popular'])->name('search.popular');
Route::get('/search', [SearchController::class, 'results'])->name('search');
Route::get('/api/search/load-more', [SearchController::class, 'loadMore'])->name('search.load-more');

Route::prefix('old')->group(function () {
    Route::get('/products', [OldProductController::class, 'index'])->name('old.products');
    Route::get('/products/{id}', [OldProductController::class, 'show'])->name('old.product.show');
    Route::get('/blog', [OldBlogController::class, 'index'])->name('old.blog');
    Route::get('/blog/{id}', [OldBlogController::class, 'show'])->name('old.blog.show');
});
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/antique', [AntiqueController::class, 'index'])->name('antique');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
// Старый формат - редирект на новый
Route::get('/product/{id}', function($id) {
    $product = \App\Models\OldProduct::where('online', true)->find($id);
    if ($product) {
        $slug = $product->slug ?: \Str::slug($product->name);
        return redirect()->route('product.show', ['id' => $product->id, 'slug' => $slug], 301);
    }
    abort(404);
});

Route::get('/shop/{id}/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/catalog/{categorySlug}', [CatalogController::class, 'index'])->name('catalog.category');
Route::get('/api/catalog/load-more', [CatalogController::class, 'loadMore'])->name('catalog.load-more');
Route::get('/contacts', [ContactsController::class, 'index'])->name('contacts');
Route::get('/delivery', [DeliveryController::class, 'index'])->name('delivery');
Route::get('/designers', [DesignersController::class, 'index'])->name('designers');
Route::get('/restaurant', [RestaurantController::class, 'index'])->name('restaurant');
Route::get('/online', [OnlineController::class, 'index'])->name('online');
Route::get('/order', [OrderController::class, 'index'])->name('order');
Route::post('/order', [OrderController::class, 'store'])->name('order.store');
Route::get('/repair', [RepairController::class, 'index'])->name('repair');
Route::get('/reviews', [ReviewsController::class, 'index'])->name('reviews');
Route::post('/reviews', [ReviewsController::class, 'store'])->name('reviews.store');
Route::get('/politics', [PoliticsController::class, 'index'])->name('politics');
if (class_exists(\App\Http\Controllers\CookiePolicyController::class)) {
    Route::get('/cookie-policy', [\App\Http\Controllers\CookiePolicyController::class, 'index'])->name('cookie-policy');
}
Route::get('/ofertaprodazha', [OfertaController::class, 'prodazha'])->name('oferta.prodazha');
Route::get('/ofertaremont', [OfertaController::class, 'remont'])->name('oferta.remont');

Route::get('/admin/modals', [ModalController::class, 'index'])->name('modals.index');

// Sitemap routes
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-products.xml', [SitemapController::class, 'products'])->name('sitemap.products');
Route::get('/sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-blog.xml', [SitemapController::class, 'blog'])->name('sitemap.blog');

if (app()->environment('local') && class_exists(\App\Http\Controllers\AiTestingController::class)) {
    Route::get('/chatbot-testing', [\App\Http\Controllers\AiTestingController::class, 'index'])->name('ai.testing');
}

if ((app()->environment(['local', 'testing']) || filter_var(env('LOCAL_VK_PUBLISHER_ENABLED', false), FILTER_VALIDATE_BOOL))
    && class_exists(\App\Http\Controllers\LocalVkPublisherController::class)) {
    Route::prefix('local-vk-publisher')
        ->withoutMiddleware([
            \App\Http\Middleware\RedirectOldUrls::class,
            \App\Http\Middleware\ShareCategories::class,
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        ])
        ->group(function () {
        Route::get('/', [\App\Http\Controllers\LocalVkPublisherController::class, 'index'])->name('local.vk-publisher.index');
        Route::get('/queue', [\App\Http\Controllers\LocalVkPublisherController::class, 'queue'])->name('local.vk-publisher.queue');
        Route::get('/automation-status', [\App\Http\Controllers\LocalVkPublisherController::class, 'automationStatus'])->name('local.vk-publisher.automation-status');
        Route::post('/automation-settings', [\App\Http\Controllers\LocalVkPublisherController::class, 'updateAutomation'])->name('local.vk-publisher.automation-settings');
        Route::get('/config-status', [\App\Http\Controllers\LocalVkPublisherController::class, 'configStatus'])->name('local.vk-publisher.config-status');
        Route::get('/preflight-status', [\App\Http\Controllers\LocalVkPublisherController::class, 'preflightStatus'])->name('local.vk-publisher.preflight-status');
        Route::post('/config-settings', [\App\Http\Controllers\LocalVkPublisherController::class, 'updateConfig'])->name('local.vk-publisher.config-settings');
        Route::post('/preflight-action', [\App\Http\Controllers\LocalVkPublisherController::class, 'preflightAction'])->name('local.vk-publisher.preflight-action');
        Route::post('/sync', [\App\Http\Controllers\LocalVkPublisherController::class, 'sync'])->name('local.vk-publisher.sync');
        Route::post('/publish-pending', [\App\Http\Controllers\LocalVkPublisherController::class, 'publishPending'])->name('local.vk-publisher.publish-pending');
        Route::post('/verify-pending', [\App\Http\Controllers\LocalVkPublisherController::class, 'verifyPending'])->name('local.vk-publisher.verify-pending');
        Route::post('/reset-statuses', [\App\Http\Controllers\LocalVkPublisherController::class, 'resetStatuses'])->name('local.vk-publisher.reset-statuses');
        Route::post('/publish/{id}', [\App\Http\Controllers\LocalVkPublisherController::class, 'publish'])->name('local.vk-publisher.publish');
        Route::post('/verify/{id}', [\App\Http\Controllers\LocalVkPublisherController::class, 'verify'])->name('local.vk-publisher.verify');
        Route::post('/reset/{id}', [\App\Http\Controllers\LocalVkPublisherController::class, 'reset'])->name('local.vk-publisher.reset');
        Route::get('/image/{id}/{idx}', [\App\Http\Controllers\LocalVkPublisherController::class, 'image'])->name('local.vk-publisher.image');
        Route::get('/log/{id}', [\App\Http\Controllers\LocalVkPublisherController::class, 'log'])->name('local.vk-publisher.log');
    });
}

// ВАЖНО: chat_fix.php загружается ПЕРВЫМ — он переопределяет singleton-ы TelegramService и ChatService,
// а также регистрирует маршруты /api/chat/start и /api/telegram/webhook с исправленной логикой.
// Singleton-ы должны быть зарегистрированы ДО того, как контроллеры будут инстанцированы через DI.
require __DIR__ . '/chat_fix.php';

if (class_exists(\App\Http\Controllers\Api\ChatController::class)) {
    Route::prefix('api/chat')->group(function () {
        // /start обрабатывается через chat_fix.php (назначает duty_manager_id)
        Route::get('/current-manager', [App\Http\Controllers\Api\ChatController::class, 'getCurrentManager'])->name('chat.current-manager');
        Route::post('/message', [App\Http\Controllers\Api\ChatController::class, 'sendMessage'])->name('chat.send');
        Route::get('/messages/{conversationId}', [App\Http\Controllers\Api\ChatController::class, 'getMessages'])->name('chat.messages');
        Route::post('/visitor-info', [App\Http\Controllers\Api\ChatController::class, 'updateVisitorInfo'])->name('chat.visitor-info');
        Route::post('/close', [App\Http\Controllers\Api\ChatController::class, 'close'])->name('chat.close');
    });
}
if (class_exists(\App\Http\Controllers\Api\ChatManagerController::class)) {
    Route::prefix('api/chat/manager')->middleware('auth')->group(function () {
        Route::get('/conversations', [App\Http\Controllers\Api\ChatManagerController::class, 'conversations'])->name('chat.manager.conversations');
        Route::get('/conversation/{id}', [App\Http\Controllers\Api\ChatManagerController::class, 'conversation'])->name('chat.manager.conversation');
        Route::post('/conversation/{id}/message', [App\Http\Controllers\Api\ChatManagerController::class, 'sendMessage'])->name('chat.manager.send');
        Route::post('/conversation/{id}/assign', [App\Http\Controllers\Api\ChatManagerController::class, 'assignManager'])->name('chat.manager.assign');
        Route::post('/conversation/{id}/read', [App\Http\Controllers\Api\ChatManagerController::class, 'markAsRead'])->name('chat.manager.read');
        Route::post('/conversation/{id}/close', [App\Http\Controllers\Api\ChatManagerController::class, 'close'])->name('chat.manager.close');
        Route::get('/stats', [App\Http\Controllers\Api\ChatManagerController::class, 'stats'])->name('chat.manager.stats');
        Route::get('/stats/{managerId}', [App\Http\Controllers\Api\ChatManagerController::class, 'managerStats'])->name('chat.manager.stats.manager');
    });
}

if (class_exists(\App\Http\Controllers\ChatInviteController::class)) {
    Route::get('/chat/invite/{token}', [App\Http\Controllers\ChatInviteController::class, 'show'])
        ->name('chat.invite');
}

if (class_exists(\App\Http\Controllers\Api\ExternalChatController::class)) {
    Route::prefix('api/external-chat')->group(function () {
        Route::post('/start', [App\Http\Controllers\Api\ExternalChatController::class, 'start'])
            ->name('external-chat.start');
        Route::get('/messages/{conversationId}', [App\Http\Controllers\Api\ExternalChatController::class, 'getMessages'])
            ->name('external-chat.messages');
        Route::post('/message', [App\Http\Controllers\Api\ExternalChatController::class, 'sendMessage'])
            ->name('external-chat.message');
    });
}

if (class_exists(\App\Http\Controllers\ChatPanelController::class)) {
    Route::prefix('chat-panel')->group(function () {
        Route::post('/login', [App\Http\Controllers\ChatPanelController::class, 'login'])->name('chat-panel.login');
        Route::get('/', [App\Http\Controllers\ChatPanelController::class, 'index'])->name('chat-panel.index');
        Route::get('/conversations', [App\Http\Controllers\ChatPanelController::class, 'getConversations'])->name('chat-panel.conversations');
        Route::get('/messages/{id}', [App\Http\Controllers\ChatPanelController::class, 'getMessages'])->name('chat-panel.messages');
        Route::post('/create-internal', [App\Http\Controllers\ChatPanelController::class, 'createInternalChat'])->name('chat-panel.create-internal');
        Route::post('/participants/{id}', [App\Http\Controllers\ChatPanelController::class, 'updateParticipants'])->name('chat-panel.participants.update');
        Route::post('/typing/{id}', [App\Http\Controllers\ChatPanelController::class, 'typing'])->name('chat-panel.typing');
        Route::post('/message/{id}', [App\Http\Controllers\ChatPanelController::class, 'sendMessage'])->name('chat-panel.send');
        Route::post('/close/{id}', [App\Http\Controllers\ChatPanelController::class, 'closeChat'])->name('chat-panel.close');
        Route::post('/assign/{id}', [App\Http\Controllers\ChatPanelController::class, 'assignManager'])->name('chat-panel.assign');
        Route::get('/stats', [App\Http\Controllers\ChatPanelController::class, 'getStats'])->name('chat-panel.stats');
    });
}
