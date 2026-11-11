<?php

declare(strict_types=1);

namespace App\Filament\Cabinet\Pages;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Enums\ContactValueType;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Enums\ProfileStatus;
use App\Enums\ProfileVisibility;
use App\Models\Achievement;
use App\Models\ContactRequest;
use App\Models\ContactType;
use App\Models\Education;
use App\Models\User;
use App\Repositories\AchievementRepository;
use App\Repositories\ContactRequestRepository;
use App\Repositories\ExamResultRepository;
use App\Services\AchievementService;
use App\Services\CabinetProfileService;
use App\Services\ContactExchangeService;
use App\Services\EducationService;
use App\Validators\ContactValueValidator;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;

class CabinetPage extends Page
{
    protected static ?string $slug = '/';

    protected static ?string $title = 'Личный кабинет';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.cabinet.pages.cabinet-page';

    public string $activeTab = 'portfolio';

    public bool $showAllPortfolio = false;

    public int $profileVisibility = ProfileVisibility::Public->value;

    public int $contactVisibility = ContactVisibility::Private->value;

    public function mount(): void
    {
        $user = $this->currentUser();
        $this->profileVisibility = ($user->profile_visibility ?? ProfileVisibility::Public)->value;
        $this->contactVisibility = ($user->contact_visibility ?? ContactVisibility::Private)->value;
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, ['portfolio', 'moderation', 'requests'], true)) {
            return;
        }

        if ($tab === 'moderation' && $this->currentUser()->isAlumnus()) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function toggleShowAllPortfolio(): void
    {
        $this->showAllPortfolio = ! $this->showAllPortfolio;
    }

    public function updatedProfileVisibility(int|string $value): void
    {
        $visibility = ProfileVisibility::tryFrom((int) $value);
        if (! $visibility instanceof ProfileVisibility) {
            return;
        }

        app(CabinetProfileService::class)->updateProfileVisibility($this->currentUser(), $visibility);

        Notification::make()
            ->title('Видимость профиля обновлена')
            ->success()
            ->send();
    }

    public function updatedContactVisibility(int|string $value): void
    {
        $visibility = ContactVisibility::tryFrom((int) $value);
        if (! $visibility instanceof ContactVisibility) {
            return;
        }

        app(CabinetProfileService::class)->updateContactVisibility($this->currentUser(), $visibility);

        Notification::make()
            ->title('Видимость контактов обновлена')
            ->success()
            ->send();
    }

    public function editContactsAction(): Action
    {
        return Action::make('editContacts')
            ->label('Изменить контакты')
            ->color('success')
            ->outlined()
            ->modalHeading('Контакты для связи')
            ->modalSubmitActionLabel('Сохранить контакты')
            ->modalWidth('xl')
            ->fillForm(function (): array {
                $contacts = $this->currentUser()
                    ->contacts()
                    ->orderBy('id')
                    ->get()
                    ->map(static fn ($contact): array => [
                        'contact_type_id' => $contact->contact_type_id,
                        'value' => $contact->value,
                    ])
                    ->all();

                return ['contacts' => $contacts];
            })
            ->schema([
                Repeater::make('contacts')
                    ->label('Способы связи')
                    ->addActionLabel('Добавить контакт')
                    ->defaultItems(0)
                    ->columns(2)
                    ->schema([
                        Select::make('contact_type_id')
                            ->label('Тип контакта')
                            ->options(fn (): array => ContactType::query()
                                ->where('is_active', true)
                                ->orderBy('id')
                                ->pluck('label', 'id')
                                ->all())
                            ->live()
                            ->required()
                            ->native(false),
                        TextInput::make('value')
                            ->label('Значение')
                            ->placeholder(function (Get $get): string {
                                $type = ContactType::query()->find((int) $get('contact_type_id'));

                                return match ($type?->value_type) {
                                    ContactValueType::Email => 'name@example.com',
                                    ContactValueType::Phone => '+7 999 123-45-67',
                                    ContactValueType::Telegram => 'username или @username',
                                    ContactValueType::Url => 'https://github.com/username',
                                    default => '+7 999 123-45-67 или @username',
                                };
                            })
                            ->dehydrateStateUsing(function (?string $state, Get $get): ?string {
                                if ($state === null) {
                                    return null;
                                }

                                $type = ContactType::query()->find((int) $get('contact_type_id'));
                                if (! $type instanceof ContactType) {
                                    return trim($state);
                                }

                                return app(ContactValueValidator::class)->normalize($type->value_type, $state);
                            })
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $type = ContactType::query()->find((int) $get('contact_type_id'));
                                if (! $type instanceof ContactType) {
                                    return;
                                }

                                $error = app(ContactValueValidator::class)->validate($type->value_type, (string) $value);
                                if ($error !== null) {
                                    $fail($error);
                                }
                            })
                            ->required()
                            ->maxLength(255),
                    ]),
            ])
            ->action(function (array $data): void {
                app(CabinetProfileService::class)->syncContacts(
                    $this->currentUser(),
                    $data['contacts'] ?? [],
                );

                Notification::make()
                    ->title('Контакты обновлены')
                    ->success()
                    ->send();
            });
    }

    public function editProfileAction(): Action
    {
        return Action::make('editProfile')
            ->label('Редактировать')
            ->color('gray')
            ->outlined()
            ->size('sm')
            ->modalHeading('Настройки профиля')
            ->modalSubmitActionLabel('Сохранить')
            ->modalWidth('2xl')
            ->fillForm(function (): array {
                $user = $this->currentUser();
                $educations = $user->isAlumnus()
                    ? $user->educations()
                        ->orderByDesc('start_date')
                        ->get()
                        ->map(static fn (Education $edu): array => [
                            'id' => $edu->id,
                            'kind' => $edu->kind->value,
                            'organization_name' => $edu->organization_name,
                            'program_name' => $edu->program_name,
                            'status' => $edu->status->value,
                            'start_date' => $edu->start_date?->format('Y-m-d'),
                            'end_date' => $edu->end_date?->format('Y-m-d'),
                            'description' => $edu->description,
                        ])
                        ->all()
                    : [];

                return [
                    'avatar_path' => $user->avatar_path,
                    'profile_status' => $user->profile_status?->value,
                    'bio' => $user->bio,
                    'educations' => $educations,
                ];
            })
            ->schema(function (): array {
                $user = $this->currentUser();
                $statusOptions = $user->isAlumnus()
                    ? [
                        ProfileStatus::Student->value => ProfileStatus::Student->label(),
                        ProfileStatus::Working->value => ProfileStatus::Working->label(),
                    ]
                    : [
                        ProfileStatus::Pupil->value => ProfileStatus::Pupil->label(),
                    ];

                $tabs = [
                    Tab::make('Профиль и о себе')
                        ->schema([
                            FileUpload::make('avatar_path')
                                ->label('Фотография профиля')
                                ->image()
                                ->disk('public')
                                ->directory('avatars')
                                ->visibility('public')
                                ->maxSize(2048),
                            Select::make('profile_status')
                                ->label('Текущий статус')
                                ->options($statusOptions)
                                ->disabled($user->isPupil())
                                ->dehydrated()
                                ->native(false),
                            Textarea::make('bio')
                                ->label('О себе')
                                ->placeholder('Расскажите об олимпиадах, интересах, месте работы или проектах...')
                                ->rows(4)
                                ->maxLength(2000),
                        ]),
                ];

                if ($user->isAlumnus()) {
                    $tabs[] = Tab::make('Образование (Вуз / курсы)')
                        ->schema([
                            $this->educationRepeater(),
                        ]);
                }

                return [
                    Tabs::make('settingsTabs')->tabs($tabs),
                ];
            })
            ->action(function (array $data): void {
                $user = $this->currentUser();

                app(CabinetProfileService::class)->updateProfile($user, [
                    'avatar_path' => $data['avatar_path'] ?? null,
                    'profile_status' => $data['profile_status'] ?? null,
                    'bio' => $data['bio'] ?? null,
                ]);

                if ($user->isAlumnus()) {
                    app(EducationService::class)->syncForAlumnus($user, $data['educations'] ?? []);
                }

                Notification::make()
                    ->title('Настройки профиля сохранены')
                    ->success()
                    ->send();
            });
    }

    public function editEducationAction(): Action
    {
        return Action::make('editEducation')
            ->label('Редактировать образование')
            ->color('gray')
            ->outlined()
            ->size('sm')
            ->visible(fn (): bool => $this->currentUser()->isAlumnus())
            ->modalHeading('Образование (Вуз / курсы)')
            ->modalSubmitActionLabel('Сохранить')
            ->modalWidth('2xl')
            ->fillForm(function (): array {
                $user = $this->currentUser();
                Gate::authorize('create', Education::class);

                $educations = $user->educations()
                    ->orderByDesc('start_date')
                    ->get()
                    ->map(static fn (Education $edu): array => [
                        'id' => $edu->id,
                        'kind' => $edu->kind->value,
                        'organization_name' => $edu->organization_name,
                        'program_name' => $edu->program_name,
                        'status' => $edu->status->value,
                        'start_date' => $edu->start_date?->format('Y-m-d'),
                        'end_date' => $edu->end_date?->format('Y-m-d'),
                        'description' => $edu->description,
                    ])
                    ->all();

                return ['educations' => $educations];
            })
            ->schema([
                $this->educationRepeater(),
            ])
            ->action(function (array $data): void {
                $user = $this->currentUser();
                Gate::authorize('create', Education::class);

                app(EducationService::class)->syncForAlumnus($user, $data['educations'] ?? []);

                Notification::make()
                    ->title('Образование сохранено')
                    ->success()
                    ->send();
            });
    }

    public function createAchievementAction(): Action
    {
        return Action::make('createAchievement')
            ->label('+ Достижение')
            ->color('primary')
            ->modalHeading('Добавить достижение')
            ->modalSubmitActionLabel('Сохранить')
            ->modalWidth('xl')
            ->schema($this->achievementFormSchema())
            ->action(function (array $data): void {
                $user = $this->currentUser();
                $achievement = app(AchievementService::class)->create($user, $data);

                $message = $achievement->moderation_status === AchievementModerationStatus::Approved
                    ? 'Достижение опубликовано в портфолио'
                    : 'Достижение отправлено на проверку администратору';

                Notification::make()
                    ->title($message)
                    ->success()
                    ->send();
            });
    }

    public function viewAchievementAction(): Action
    {
        return Action::make('viewAchievement')
            ->modalHeading(fn (array $arguments): string => $this->resolveUserAchievement($arguments)->title)
            ->modalWidth('xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Закрыть')
            ->modalContent(function (array $arguments) {
                $achievement = $this->resolveUserAchievement($arguments);

                return view('filament.cabinet.modals.achievement-details', [
                    'achievement' => $achievement,
                ]);
            })
            ->extraModalFooterActions(fn (array $arguments): array => [
                $this->editAchievementAction()
                    ->arguments($arguments)
                    ->cancelParentActions(),
                $this->deleteAchievementAction()
                    ->arguments($arguments)
                    ->cancelParentActions(),
            ]);
    }

    public function editAchievementAction(): Action
    {
        return Action::make('editAchievement')
            ->label('Редактировать')
            ->color('gray')
            ->outlined()
            ->modalHeading('Редактировать достижение')
            ->modalDescription(fn (): ?string => $this->currentUser()->isPupil()
                ? 'После сохранения изменение будет повторно отправлено на проверку администратору.'
                : null)
            ->modalSubmitActionLabel('Сохранить изменения')
            ->modalWidth('xl')
            ->fillForm(function (array $arguments): array {
                $achievement = $this->resolveUserAchievement($arguments);
                Gate::authorize('update', $achievement);

                return [
                    'kind' => $achievement->kind->value,
                    'title' => $achievement->title,
                    'year' => $achievement->year,
                    'description' => $achievement->description,
                    'result' => $achievement->detail?->result,
                    'evidence' => $achievement->evidence
                        ->map(static fn ($item): array => [
                            'url' => $item->url,
                            'file_path' => $item->file_path,
                        ])
                        ->all(),
                ];
            })
            ->schema($this->achievementFormSchema())
            ->action(function (array $data, array $arguments): void {
                $user = $this->currentUser();
                $achievement = $this->resolveUserAchievement($arguments);
                Gate::authorize('update', $achievement);

                $updated = app(AchievementService::class)->update($user, $achievement, $data);

                $message = $updated->moderation_status === AchievementModerationStatus::Approved
                    ? 'Достижение обновлено'
                    : 'Достижение обновлено и отправлено на проверку';

                Notification::make()
                    ->title($message)
                    ->success()
                    ->send();
            });
    }

    public function deleteAchievementAction(): Action
    {
        return Action::make('deleteAchievement')
            ->label('Удалить')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Удалить достижение?')
            ->modalDescription('Это действие нельзя отменить.')
            ->action(function (array $arguments): void {
                $achievement = $this->resolveUserAchievement($arguments);
                Gate::authorize('delete', $achievement);

                app(AchievementService::class)->delete($this->currentUser(), $achievement);

                Notification::make()
                    ->title('Достижение удалено')
                    ->success()
                    ->send();
            });
    }

    public function acceptContactRequest(int $requestId): void
    {
        $request = ContactRequest::query()->findOrFail($requestId);
        Gate::authorize('accept', $request);

        app(ContactExchangeService::class)->accept($this->currentUser(), $request);

        Notification::make()
            ->title('Запрос принят. Контакты открыты в обе стороны')
            ->success()
            ->send();
    }

    public function declineContactRequest(int $requestId): void
    {
        $request = ContactRequest::query()->findOrFail($requestId);
        Gate::authorize('decline', $request);

        app(ContactExchangeService::class)->decline($this->currentUser(), $request);

        Notification::make()
            ->title('Запрос отклонён')
            ->info()
            ->send();
    }

    public function cancelContactRequest(int $requestId): void
    {
        $request = ContactRequest::query()->findOrFail($requestId);
        Gate::authorize('cancel', $request);

        app(ContactExchangeService::class)->cancel($this->currentUser(), $request);

        Notification::make()
            ->title('Исходящий запрос отменён')
            ->info()
            ->send();
    }

    public function revokeContactRequestAction(): Action
    {
        return Action::make('revokeContactRequest')
            ->label('Отозвать доступ')
            ->color('danger')
            ->outlined()
            ->size('xs')
            ->requiresConfirmation()
            ->modalHeading('Отозвать взаимный доступ к контактам?')
            ->modalDescription('После отзыва стороны перестанут видеть скрытые контакты друг друга.')
            ->action(function (array $arguments): void {
                $request = ContactRequest::query()->findOrFail((int) ($arguments['request'] ?? 0));
                Gate::authorize('revoke', $request);

                app(ContactExchangeService::class)->revoke($this->currentUser(), $request);

                Notification::make()
                    ->title('Доступ к контактам отозван')
                    ->info()
                    ->send();
            });
    }

    public function examSubjectColSpanClass(int $index, int $subjectsCount): string
    {
        if ($subjectsCount <= 1) {
            return 'sm:col-span-3';
        }

        if ($subjectsCount === 2) {
            return 'sm:col-span-2';
        }

        if ($subjectsCount === 3) {
            return 'sm:col-span-2';
        }

        if ($subjectsCount === 4) {
            return $index < 3 ? 'sm:col-span-2' : 'sm:col-span-3';
        }

        return 'sm:col-span-2';
    }

    public function examSumColSpanClass(int $subjectsCount): string
    {
        return match ($subjectsCount) {
            1 => 'sm:col-span-3',
            2 => 'sm:col-span-2',
            3 => 'sm:col-span-6',
            4 => 'sm:col-span-3',
            default => 'sm:col-span-2',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = $this->currentUser()->load([
            'contacts.contactType',
            'educations' => static fn ($query) => $query->orderByDesc('start_date'),
        ]);

        $achievementRepo = app(AchievementRepository::class);
        $examResultRepo = app(ExamResultRepository::class);
        $contactRequestRepo = app(ContactRequestRepository::class);

        $examResults = $examResultRepo->forUser($user);
        $examSum = (int) $examResults->sum('score');

        $portfolioAchievements = $achievementRepo->approvedPortfolioAchievementsForUser($user);
        $moderationQueue = $achievementRepo->moderationQueueForUser($user);

        $incomingRequests = $contactRequestRepo->incomingForUser($user);
        $outgoingRequests = $contactRequestRepo->outgoingForUser($user);
        $pendingIncomingCount = $contactRequestRepo->countPendingIncomingForUser($user);

        $visiblePortfolio = $this->showAllPortfolio
            ? $portfolioAchievements
            : $portfolioAchievements->take(4);

        return [
            'user' => $user,
            'profileVisibilityOptions' => ProfileVisibility::cases(),
            'contactVisibilityOptions' => ContactVisibility::cases(),
            'examResults' => $examResults,
            'examSum' => $examSum,
            'portfolioAchievements' => $portfolioAchievements,
            'visiblePortfolio' => $visiblePortfolio,
            'moderationQueue' => $moderationQueue,
            'moderationCount' => $moderationQueue->count(),
            'incomingRequests' => $incomingRequests,
            'outgoingRequests' => $outgoingRequests,
            'pendingIncomingCount' => $pendingIncomingCount,
            'formatContactValue' => static function (ContactValueType $type, string $value): string {
                if ($type === ContactValueType::Telegram) {
                    return '@'.ltrim($value, '@');
                }

                return $value;
            },
        ];
    }

    /**
     * @return array<int, Component>
     */
    private function achievementFormSchema(): array
    {
        return [
            Select::make('kind')
                ->label('Тип достижения')
                ->options(collect(AchievementKind::cases())->mapWithKeys(
                    static fn (AchievementKind $kind): array => [$kind->value => $kind->label()],
                )->all())
                ->default(AchievementKind::Olympiad->value)
                ->required()
                ->native(false),
            TextInput::make('title')
                ->label('Название')
                ->placeholder('Например: Всероссийская олимпиада школьников')
                ->required()
                ->maxLength(255),
            TextInput::make('result')
                ->label('Результат (предмет и место)')
                ->placeholder('Например: Призёр всероссийского этапа ВСОШ')
                ->maxLength(255),
            TextInput::make('year')
                ->label('Год')
                ->numeric()
                ->minValue(1990)
                ->maxValue((int) date('Y') + 1)
                ->default((int) date('Y')),
            Textarea::make('description')
                ->label('Описание')
                ->rows(3)
                ->maxLength(2000),
            Repeater::make('evidence')
                ->label('Подтверждающие материалы')
                ->addActionLabel('Добавить материал')
                ->defaultItems(0)
                ->columns(2)
                ->schema([
                    TextInput::make('url')
                        ->label('Ссылка (диплом, репозиторий, сайт)')
                        ->url()
                        ->maxLength(2048),
                    FileUpload::make('file_path')
                        ->label('Файл (PDF или фото)')
                        ->disk('public')
                        ->directory('achievement-evidence')
                        ->visibility('public')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120),
                ]),
        ];
    }

    private function educationRepeater(): Repeater
    {
        return Repeater::make('educations')
            ->label('История обучения')
            ->addActionLabel('Добавить место обучения')
            ->defaultItems(0)
            ->collapsible()
            ->itemLabel(fn (array $state): string => trim((string) ($state['organization_name'] ?? 'Новое обучение')))
            ->schema([
                Hidden::make('id'),
                Select::make('kind')
                    ->label('Тип')
                    ->options(collect(EducationKind::cases())->mapWithKeys(
                        static fn (EducationKind $kind): array => [$kind->value => $kind->label()],
                    )->all())
                    ->default(EducationKind::University->value)
                    ->required()
                    ->native(false),
                TextInput::make('organization_name')
                    ->label('Вуз или организация')
                    ->required()
                    ->maxLength(255),
                TextInput::make('program_name')
                    ->label('Направление / программа')
                    ->maxLength(255),
                Select::make('status')
                    ->label('Статус обучения')
                    ->options(collect(EducationStatus::cases())->mapWithKeys(
                        static fn (EducationStatus $status): array => [$status->value => $status->label()],
                    )->all())
                    ->default(EducationStatus::InProgress->value)
                    ->live()
                    ->required()
                    ->native(false),
                DatePicker::make('start_date')
                    ->label('Дата начала')
                    ->required()
                    ->native(false),
                DatePicker::make('end_date')
                    ->label(fn (Get $get): string => (int) $get('status') === EducationStatus::InProgress->value
                        ? 'Ожидаемая дата окончания'
                        : 'Дата окончания')
                    ->native(false),
                Textarea::make('description')
                    ->label('Комментарий')
                    ->rows(2)
                    ->maxLength(1000),
            ])
            ->columns(2);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function resolveUserAchievement(array $arguments): Achievement
    {
        $achievementId = (int) ($arguments['achievement'] ?? 0);

        $achievement = Achievement::query()
            ->with(['detail', 'evidence'])
            ->findOrFail($achievementId);

        Gate::authorize('view', $achievement);

        return $achievement;
    }

    private function currentUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
