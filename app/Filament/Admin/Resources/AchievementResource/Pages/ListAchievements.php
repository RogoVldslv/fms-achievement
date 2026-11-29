<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\AchievementResource\Pages;

use App\Enums\AchievementModerationStatus;
use App\Filament\Admin\Resources\AchievementResource;
use App\Repositories\AchievementRepository;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListAchievements extends ListRecords
{
    protected static string $resource = AchievementResource::class;

    protected static ?string $title = 'Модерация достижений';

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = app(AchievementRepository::class)->moderationTabCounts();

        return [
            'pending' => Tab::make('Нужно принять')
                ->icon(Heroicon::OutlinedClock)
                ->badge($counts['pending'])
                ->badgeColor('warning')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('moderation_status', AchievementModerationStatus::Pending)),
            'rejected' => Tab::make('Отклонённые')
                ->icon(Heroicon::OutlinedXCircle)
                ->badge($counts['rejected'])
                ->badgeColor('danger')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('moderation_status', AchievementModerationStatus::Rejected)),
            'approved' => Tab::make('Принятые')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->badge($counts['approved'])
                ->badgeColor('success')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('moderation_status', AchievementModerationStatus::Approved)),
        ];
    }
}
