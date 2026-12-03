<?php

declare(strict_types=1);

namespace App\Livewire;

use Filament\Livewire\Topbar;
use Illuminate\Contracts\View\View;

class AppTopbar extends Topbar
{
    public function render(): View
    {
        return view('livewire.app-topbar');
    }
}
