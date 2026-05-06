<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MobileController;

/*
|--------------------------------------------------------------------------
| API для Провинтажа (provintag.ru)
|--------------------------------------------------------------------------
|
| Все эндпоинты защищены API ключом.
| Передать ключ можно через: X-Api-Key заголовок, ?api_key= параметр, или Bearer token.
|
| GET /api/provintage/products        — список товаров с ссылками на фото
| GET /api/provintage/products/{id}   — один товар
| GET /api/provintage/image?path=...  — изображение (оригинал или с ватермаркой Провинтажа)
|
*/

// ─── TG Queue API (Telegram → VK очередь) ────────────────────────────────────
// Защита через X-Queue-Secret заголовок или ?secret= параметр.
// Секрет обязан быть задан в окружении, иначе API отвечает 401.
Route::prefix('tg-queue')->group(function () {
    Route::options('{any}', [\App\Http\Controllers\TgQueueController::class, 'options'])
        ->where('any', '.*');

    Route::get('/',                    [\App\Http\Controllers\TgQueueController::class, 'index']);
    Route::get('/stats',               [\App\Http\Controllers\TgQueueController::class, 'stats']);
    Route::get('/image/{id}/{idx}',    [\App\Http\Controllers\TgQueueController::class, 'image']);
    Route::post('/{id}/mark-sent',     [\App\Http\Controllers\TgQueueController::class, 'markSent']);
    Route::post('/{id}/skip',          [\App\Http\Controllers\TgQueueController::class, 'skip']);
    Route::post('/{id}/refetch',       [\App\Http\Controllers\TgQueueController::class, 'refetch']);
    Route::post('/refetch-all',        [\App\Http\Controllers\TgQueueController::class, 'refetchAll']);
    Route::delete('/{id}',             [\App\Http\Controllers\TgQueueController::class, 'destroy']);
});

// ─── Mobile API (woodstream.online) ──────────────────────────────────────────
Route::prefix('mobile')->group(function () {
    // Основные разделы
    Route::get('/home',           [MobileController::class, 'home']);
    Route::get('/banners',        [MobileController::class, 'banners']);
    Route::get('/categories',     [MobileController::class, 'categories']);
    Route::get('/search',         [MobileController::class, 'search']);
    
    // Товары
    Route::get('/products',       [MobileController::class, 'products']);
    Route::get('/products/{id}',  [MobileController::class, 'product'])->whereNumber('id');
    Route::get('/new-arrivals',   [MobileController::class, 'newArrivals']);
    Route::get('/sale',           [MobileController::class, 'sale']);

    // SMS и Авторизация (публичные)
    Route::post('/send-sms',      [MobileController::class, 'sendSmsCode']);
    Route::post('/verify-sms',    [MobileController::class, 'verifySmsCode']);
    Route::post('/auth/register', [MobileController::class, 'authRegister']);
    Route::post('/auth/login',    [MobileController::class, 'authLogin']);
    Route::post('/order/guest',   [MobileController::class, 'orderGuest']);

    // Защищенные маршруты (профиль, заказы, корзина, чат, избранное)
    Route::middleware('auth:sanctum')->group(function () {
        // Профиль
        Route::get('/profile',        [MobileController::class, 'profile']);
        Route::post('/profile',       [MobileController::class, 'profileUpdate']);
        Route::post('/auth/logout',   [MobileController::class, 'authLogout']);
        
        // Смена контактов (с подтверждением через SMS/Email)
        Route::post('/change-phone/request', [MobileController::class, 'requestPhoneChange']);
        Route::post('/change-phone/confirm', [MobileController::class, 'confirmPhoneChange']);
        Route::post('/change-email/request', [MobileController::class, 'requestEmailChange']);
        Route::post('/change-email/confirm', [MobileController::class, 'confirmEmailChange']);

        // Корзина (Cart)
        Route::get('/cart',           [MobileController::class, 'cartGet']);
        Route::post('/cart/add',      [MobileController::class, 'cartAdd']);
        Route::post('/cart/update',   [MobileController::class, 'cartUpdate']);
        Route::post('/cart/remove',   [MobileController::class, 'cartRemove']);
        Route::post('/cart/clear',    [MobileController::class, 'cartClear']);

        // Избранное (Favorites)
        Route::get('/favorites',      [MobileController::class, 'favoritesList']);
        Route::post('/favorites',     [MobileController::class, 'favoritesToggle']);

        // Заказы
        Route::get('/orders',         [MobileController::class, 'orderHistory']);
        Route::get('/orders/{id}',    [MobileController::class, 'orderDetail'])->whereNumber('id');
        Route::post('/orders/create', [MobileController::class, 'orderCreate']);
        Route::post('/orders/batch',  [MobileController::class, 'orderBatch']);
        Route::post('/orders/{id}/cancel', [MobileController::class, 'orderCancel'])->whereNumber('id');

        // Чат с менеджером
        Route::post('/chat/start',    [MobileController::class, 'chatStart']);
        Route::get('/chat/list',      [MobileController::class, 'chatList']);
        Route::get('/chat/{id}',      [MobileController::class, 'chatMessages'])->whereNumber('id');
        Route::post('/chat/{id}/send',[MobileController::class, 'chatSend'])->whereNumber('id');
        Route::post('/chat/{id}/close',[MobileController::class, 'chatClose'])->whereNumber('id');

        // Заявка на обратный звонок или консультацию
        Route::post('/contact-request', [MobileController::class, 'contactRequest']);
    });
});

// Legacy / Banners-only prefix (used by older versions)
Route::prefix('mobile-app')->group(function () {
    Route::get('/banners', [\App\Http\Controllers\Api\MobileAppController::class, 'banners']);
});

// ─── Telegram Web App API ───────────────────────────────────────────────────
if (file_exists(app_path('Http/Controllers/Api/TelegramWebAuthController.php'))) {
    Route::prefix('telegram-web')->group(function () {
        Route::post('/auth/login', [\App\Http\Controllers\Api\TelegramWebAuthController::class, 'login']);

        Route::middleware('telegram-web.auth')->group(function () {
            Route::get('/auth/me', [\App\Http\Controllers\Api\TelegramWebAuthController::class, 'me']);
            Route::post('/auth/logout', [\App\Http\Controllers\Api\TelegramWebAuthController::class, 'logout']);
            Route::get('/mock/state', [\App\Http\Controllers\Api\TelegramWebMockController::class, 'state']);
            Route::get('/mock/media/{mediaId}/file', [\App\Http\Controllers\Api\TelegramWebMockController::class, 'downloadMedia']);
            Route::post('/mock/chats/{chatPeerId}/open', [\App\Http\Controllers\Api\TelegramWebMockController::class, 'openChat']);
            Route::post('/mock/chats/{chatPeerId}/messages', [\App\Http\Controllers\Api\TelegramWebMockController::class, 'sendMessage']);
        });
    });
}

// ─── Provintage External API ────────────────────────────────────────────────
if (file_exists(app_path('Http/Controllers/Api/ProvintageController.php'))) {
    Route::prefix('provintage')
        ->middleware(\App\Http\Middleware\ProvintageApiAuth::class)
        ->group(function () {
            Route::get('/products', [\App\Http\Controllers\Api\ProvintageController::class, 'products']);
            Route::get('/products/{id}', [\App\Http\Controllers\Api\ProvintageController::class, 'product']);
            Route::get('/image', [\App\Http\Controllers\Api\ProvintageController::class, 'image']);
        });
}
