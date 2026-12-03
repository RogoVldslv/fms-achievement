<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;

class CabinetPanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $this->configureSharedPanel($panel)
            ->default()
            ->id('cabinet')
            ->path('cabinet')
            ->topNavigation()
            ->homeUrl('/')
            ->discoverPages(in: app_path('Filament/Cabinet/Pages'), for: 'App\\Filament\\Cabinet\\Pages');
    }
}
