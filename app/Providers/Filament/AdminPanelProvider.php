<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;

class AdminPanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $this->configureSharedPanel($panel)
            ->id('admin')
            ->path('admin')
            ->navigation(false)
            ->homeUrl('/admin')
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources');
    }
}
