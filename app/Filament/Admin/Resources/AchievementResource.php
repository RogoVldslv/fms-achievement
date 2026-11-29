<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Filament\Admin\Resources\AchievementResource\Pages\ListAchievements;
use App\Models\Achievement;
use App\Models\User;
use App\Repositories\AchievementRepository;
use App\Services\AchievementModerationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AchievementResource extends Resource
{
    protected static ?string $model = Achievement::class;

    protected static ?string $slug = 'achievements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Модерация достижений';

    protected static ?string $modelLabel = 'Достижение';

    protected static ?string $pluralModelLabel = 'Модерация достижений';

    protected static ?int $navigationSort = 1;

    public static function getRoutePrefix(Panel $panel): string
    {
        return '';
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'achievements';
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = app(AchievementRepository::class)->moderationTabCounts()['pending'];

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * @return Builder<Achievement>
     */
    public static function getEloquentQuery(): Builder
    {
        return app(AchievementRepository::class)->adminModerationBaseQuery();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordAction('view')
            ->columns([
                TextColumn::make('user.last_name')
                    ->label('Участник')
                    ->formatStateUsing(static fn (Achievement $record): string => $record->user?->fullName() ?? '—')
                    ->description(static fn (Achievement $record): ?string => $record->user?->email)
                    ->searchable(['user.last_name', 'user.first_name', 'user.email']),
                TextColumn::make('title')
                    ->label('Достижение')
                    ->description(static fn (Achievement $record): ?string => $record->detail?->result)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('kind')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(static fn (AchievementKind $state): string => $state->label())
                    ->color('gray'),
                TextColumn::make('year')
                    ->label('Год')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('evidence_count')
                    ->label('Пруфы')
                    ->badge()
                    ->formatStateUsing(static fn (int|string|null $state): string => ((int) $state) > 0 ? "Файлы/ссылки: {$state}" : 'Нет')
                    ->color(static fn (int|string|null $state): string => ((int) $state) > 0 ? 'info' : 'gray'),
                TextColumn::make('moderation_status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(static fn (AchievementModerationStatus $state): string => $state->label())
                    ->color(static fn (AchievementModerationStatus $state): string => match ($state) {
                        AchievementModerationStatus::Pending => 'warning',
                        AchievementModerationStatus::Approved => 'success',
                        AchievementModerationStatus::Rejected => 'danger',
                    }),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label('Тип достижения')
                    ->options(collect(AchievementKind::cases())->mapWithKeys(
                        static fn (AchievementKind $kind): array => [$kind->value => $kind->label()],
                    )->all()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Подробнее')
                    ->modalHeading(static fn (Achievement $record): string => $record->title)
                    ->modalWidth('2xl')
                    ->modalContent(static fn (Achievement $record): View => view(
                        'filament.admin.modals.achievement-moderation-details',
                        ['achievement' => $record->loadMissing(['user', 'detail', 'evidence', 'verifiedByAdmin', 'rejectedByAdmin'])],
                    ))
                    ->extraModalFooterActions([
                        self::approveAction(cancelParent: true),
                        self::rejectAction(cancelParent: true),
                    ]),
                self::approveAction(),
                self::rejectAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAchievements::route('/'),
        ];
    }

    private static function approveAction(bool $cancelParent = false): Action
    {
        $action = Action::make($cancelParent ? 'approveFromModal' : 'approve')
            ->label('Подтвердить')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(static fn (Achievement $record): bool => $record->moderation_status !== AchievementModerationStatus::Approved)
            ->requiresConfirmation()
            ->modalHeading('Подтвердить достижение?')
            ->modalDescription('Вы уверены, что хотите подтвердить это достижение? После одобрения оно будет отображаться в портфолио пользователя.')
            ->modalSubmitActionLabel('Да, подтвердить')
            ->modalCancelActionLabel('Отмена')
            ->action(function (Achievement $record): void {
                $admin = Auth::user();
                abort_unless($admin instanceof User, 403);
                Gate::authorize('approve', $record);

                app(AchievementModerationService::class)->approve($admin, $record);

                Notification::make()
                    ->title('Достижение подтверждено и перенесено во вкладку «Принятые»')
                    ->success()
                    ->send();
            });

        if ($cancelParent) {
            $action->cancelParentActions();
        }

        return $action;
    }

    private static function rejectAction(bool $cancelParent = false): Action
    {
        $action = Action::make($cancelParent ? 'rejectFromModal' : 'reject')
            ->label('Отклонить')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(static fn (Achievement $record): bool => $record->moderation_status !== AchievementModerationStatus::Rejected)
            ->modalHeading('Отклонить достижение?')
            ->modalDescription('Укажите причину отклонения — участник увидит её в личном кабинете.')
            ->modalSubmitActionLabel('Отклонить')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Причина отклонения')
                    ->placeholder('Например: приложите скан диплома или ссылку на протокол результатов.')
                    ->required()
                    ->rows(3)
                    ->maxLength(2000),
            ])
            ->action(function (Achievement $record, array $data): void {
                $admin = Auth::user();
                abort_unless($admin instanceof User, 403);
                Gate::authorize('reject', $record);

                app(AchievementModerationService::class)->reject($admin, $record, (string) $data['rejection_reason']);

                Notification::make()
                    ->title('Достижение отклонено и перенесено во вкладку «Отклонённые»')
                    ->warning()
                    ->send();
            });

        if ($cancelParent) {
            $action->cancelParentActions();
        }

        return $action;
    }
}
