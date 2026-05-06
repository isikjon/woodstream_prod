<?php

namespace App\Providers\Filament;

use App\Filament\Resources\ArticleResource;
use App\Filament\Resources\BannerResource;
use App\Filament\Resources\BlogResource;
use App\Filament\Resources\BookingManagerResource;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\ChatConversationResource;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\ContactResource;
use App\Filament\Resources\DutyManagerResource;
use App\Filament\Resources\DutyScheduleResource;
use App\Filament\Resources\ManagerResource;
use App\Filament\Resources\MaterialResource;
use App\Filament\Resources\OldProductResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PopupResource;
use App\Filament\Resources\PortfolioResource;
use App\Filament\Resources\RequestResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\MobileAppBannerResource;
use App\Filament\Resources\SocialNetworkResource;
use App\Filament\Resources\UserResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Middleware\SetImageContext;
use App\Http\Middleware\AdminPerformanceLog;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('WOODSTREAM')
            ->login()
            ->homeUrl('/admin/old-products')
            ->sidebarWidth('200px')
            ->maxContentWidth('full')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->resources([
                OldProductResource::class,
                ChatConversationResource::class,
                UserResource::class,
                ArticleResource::class,
                BlogResource::class,
                BookingManagerResource::class,
                CategoryResource::class,
                ClientResource::class,
                ContactResource::class,
                DutyManagerResource::class,
                DutyScheduleResource::class,
                ManagerResource::class,
                MaterialResource::class,
                PageResource::class,
                PopupResource::class,
                PortfolioResource::class,
                RequestResource::class,
                ReviewResource::class,
                SocialNetworkResource::class,
                MobileAppBannerResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                \App\Filament\Pages\EditHomeTexts::class,
                \App\Filament\Pages\ManagerChatAnalytics::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                AdminPerformanceLog::class,
                SetImageContext::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationItems([
                NavigationItem::make('Старая админка')
                    ->url('https://old.woodstream.online/admin/admin_products', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->sort(100),
            ])
            ->databaseNotifications(false)
            ->databaseNotificationsPolling(false)
            ->globalSearchDebounce('500ms')
            ->renderHook(
                'panels::head.start',
                fn () => view('filament.hooks.disable-logging')
            )
            ->renderHook(
                'panels::head.end',
                fn () => view('filament.hooks.styles')
            )
            ->renderHook(
                'panels::body.end',
                fn () => view('filament.hooks.scripts')
            );
    }
}
