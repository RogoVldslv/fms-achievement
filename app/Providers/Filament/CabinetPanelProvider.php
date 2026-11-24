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
            ->favicon(asset('images/fms-logo.jpg'))
            ->brandLogoHeight('2rem')
            ->brandLogo(static fn (): HtmlString => new HtmlString(
                '<span style="display: inline-flex; align-items: center; gap: 0.625rem;" class="inline-flex items-center gap-2.5 font-bold text-slate-900 text-base tracking-tight">'
                .'<img src="'.e(asset('images/fms-logo.jpg')).'" alt="ФМШ" style="height: 2rem; width: 2rem; object-fit: contain;" class="h-8 w-8 shrink-0 rounded-md object-contain">'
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
