<?php

declare(strict_types=1);

namespace App\Filament\AvatarProviders;

use App\Models\User;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        if ($record instanceof User && filled($avatarUrl = $record->avatarUrl())) {
            return $avatarUrl;
        }

        $initials = $record instanceof User
            ? $record->initials()
            : mb_strtoupper(mb_substr(trim((string) Filament::getNameForDefaultAvatar($record)), 0, 2));

        $safeInitials = htmlspecialchars($initials !== '' ? $initials : '?', ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="{$safeInitials}">
  <rect width="64" height="64" rx="16" fill="#FFF7ED"/>
  <text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" fill="#EA580C" font-family="system-ui, -apple-system, sans-serif" font-size="24" font-weight="700">{$safeInitials}</text>
</svg>
SVG;

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }
}
