<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Http\Middleware\AuthenticatePanel;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CabinetPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('cabinet')
            ->path('cabinet')
            ->topNavigation()
            ->darkMode(false)
            ->breadcrumbs(false)
            ->globalSearch(false)
            ->maxContentWidth(Width::SevenExtraLarge)
            ->homeUrl('/')
            ->brandLogo(static fn (): HtmlString => new HtmlString(
                '<span class="inline-flex items-center gap-2.5 font-bold text-slate-900 text-base tracking-tight">'
                .'<span class="inline-flex h-7 items-center justify-center rounded-md bg-orange-500 px-2 text-xs font-extrabold text-white shadow-xs">ФМШ</span>'
                .'<span>ФМШ Достижения</span>'
                .'</span>'
            ))
            ->colors([
                'primary' => Color::Orange,
            ])
            ->navigationItems([
                NavigationItem::make('Лента')
                    ->url('/')
                    ->sort(1),
            ])
            ->viteTheme('resources/css/filament/cabinet/theme.css')
            ->discoverPages(in: app_path('Filament/Cabinet/Pages'), for: 'App\\Filament\\Cabinet\\Pages')
            ->middleware([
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
                AuthenticatePanel::class,
            ]);
    }
}
