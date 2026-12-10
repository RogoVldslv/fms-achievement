@php
    /** @var \App\Models\User $user */
    $membershipBadgeParts = array_filter([
        $user->membership_type?->label() ?? $user->role->label(),
        $user->school_graduation_year ? 'Выпуск '.$user->school_graduation_year : null,
    ]);
    $avatarUrl = $user->avatarUrl();
    $initials = $user->initials();
    $subjectsCount = $examResults->count();
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Верхний блок: карточка профиля + карточка "Контакты и доступ" --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Левая карточка (профиль) --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-4 flex flex-col items-center justify-center text-center">
                <button
                    type="button"
                    wire:click="mountAction('uploadAvatar')"
                    title="Загрузить фотографию профиля"
                    style="border: 0; outline: none; background: transparent;"
                    class="group relative block h-36 w-36 shrink-0 appearance-none cursor-pointer overflow-hidden rounded-xl border-0 bg-transparent p-0 outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40"
                >
                    @if ($avatarUrl)
                        <img
                            src="{{ $avatarUrl }}"
                            alt="{{ $user->fullName() }}"
                            class="h-36 w-36 rounded-xl border border-slate-200 object-cover object-top transition group-hover:brightness-75"
                        >
                        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-900/45 text-xs font-semibold text-white opacity-0 transition group-hover:opacity-100">
                            Изменить фото
                        </span>
                    @else
                        <div class="flex h-36 w-36 flex-col items-center justify-center gap-1 rounded-xl border border-orange-200 bg-orange-50 text-orange-600 transition group-hover:bg-orange-100/70">
                            <span class="text-3xl font-bold">{{ $initials }}</span>
                            <span class="text-xs font-medium text-orange-700">Загрузить фото</span>
                        </div>
                    @endif
                </button>

                <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">
                    {{ $user->fullName() }}
                </h1>

                @if ($membershipBadgeParts !== [])
                    <span class="mt-2 inline-flex items-center rounded-md bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 ring-1 ring-orange-200/70">
                        {{ implode(' · ', $membershipBadgeParts) }}
                    </span>
                @endif
            </div>

            {{-- Правая карточка ("Контакты и доступ") --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-8 flex flex-col justify-between">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900">
                        Контакты и доступ
                    </h2>

                    {{ $this->editContactsAction }}
                </div>

                <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-12">
                    {{-- Контакты --}}
                    <div class="md:col-span-7 space-y-3 text-sm">
                        @forelse ($user->contacts as $contact)
                            <div class="grid grid-cols-12 items-baseline gap-2">
                                <span class="col-span-4 text-slate-500">
                                    {{ $contact->contactType?->label }}:
                                </span>
                                <span class="col-span-8 font-medium text-slate-900 break-all">
                                    {{ $formatContactValue($contact->contactType->value_type, $contact->value) }}
                                </span>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-3 text-slate-500">
                                Контакты ещё не добавлены. Нажмите «Изменить контакты», чтобы указать телефон, почту или Telegram.
                            </div>
                        @endforelse
                    </div>

                    {{-- Настройки видимости --}}
                    <div class="md:col-span-5 md:border-l md:border-slate-200 md:pl-6 space-y-4">
                        <div>
                            <label for="profile_visibility" class="block text-xs font-medium text-slate-500">
                                Видимость профиля
                            </label>
                            <select
                                id="profile_visibility"
                                wire:model.live="profileVisibility"
                                class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                            >
                                @foreach ($profileVisibilityOptions as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="contact_visibility" class="block text-xs font-medium text-slate-500">
                                Видимость контактов
                            </label>
                            <select
                                id="contact_visibility"
                                wire:model.live="contactVisibility"
                                class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                            >
                                @foreach ($contactVisibilityOptions as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Нижняя карточка с вкладками --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            {{-- Навигация вкладок --}}
            <div class="flex flex-wrap items-center gap-6 border-b border-slate-200 px-6 pt-2">
                <button
                    type="button"
                    wire:click="setActiveTab('portfolio')"
                    @class([
                        'cursor-pointer border-b-2 py-3.5 text-sm font-semibold transition',
                        'border-orange-500 text-slate-900' => $activeTab === 'portfolio',
                        'border-transparent text-slate-500 hover:text-slate-800' => $activeTab !== 'portfolio',
                    ])
                >
                    Портфолио и баллы
                </button>

                @if (! $user->isAlumnus())
                    <button
                        type="button"
                        wire:click="setActiveTab('moderation')"
                        @class([
                            'inline-flex cursor-pointer items-center gap-2 border-b-2 py-3.5 text-sm font-semibold transition',
                            'border-orange-500 text-slate-900' => $activeTab === 'moderation',
                            'border-transparent text-slate-500 hover:text-slate-800' => $activeTab !== 'moderation',
                        ])
                    >
                        <span>На проверке / Отклонённые</span>
                        @if ($moderationCount > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-200 px-1.5 text-xs font-bold text-slate-700">
                                {{ $moderationCount }}
                            </span>
                        @endif
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="setActiveTab('requests')"
                    @class([
                        'inline-flex cursor-pointer items-center gap-2 border-b-2 py-3.5 text-sm font-semibold transition',
                        'border-orange-500 text-slate-900' => $activeTab === 'requests',
                        'border-transparent text-slate-500 hover:text-slate-800' => $activeTab !== 'requests',
                    ])
                >
                    <span>Запросы контактов</span>
                    @if ($pendingIncomingCount > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1.5 text-xs font-bold text-white">
                            {{ $pendingIncomingCount }}
                        </span>
                    @endif
                </button>
            </div>

            {{-- Контент вкладок --}}
            <div class="p-6">
                @if ($activeTab === 'portfolio')
                    <div class="space-y-6">
                        {{-- Блок "О себе" + кнопка "Редактировать" --}}
                        <div class="flex flex-col gap-5 border-b border-slate-100 pb-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="max-w-3xl">
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                        О себе
                                    </div>
                                    <p class="mt-1.5 text-sm leading-6 text-slate-800 whitespace-pre-line">
                                        {{ $user->bio ?: 'Информация «О себе» пока не заполнена.' }}
                                    </p>
                                </div>

                                <div class="shrink-0">
                                    {{ $this->editProfileAction }}
                                </div>
                            </div>

                            @if ($user->isAlumnus())
                                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-5">
                                    <div>
                                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Образование
                                        </div>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Вузы, факультеты и дополнительные курсы
                                        </p>
                                    </div>

                                    @if ($user->educations->isNotEmpty())
                                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            @foreach ($user->educations as $education)
                                                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-2xs">
                                                    <div class="flex items-start justify-between gap-2">
                                                        <div class="font-semibold text-slate-900">
                                                            {{ $education->organization_name }}
                                                        </div>
                                                        <span class="shrink-0 rounded-md bg-orange-50 px-2 py-0.5 text-[11px] font-medium text-orange-700 ring-1 ring-orange-200/70">
                                                            {{ $education->kind->label() }}
                                                        </span>
                                                    </div>
                                                    @if ($education->program_name)
                                                        <div class="mt-1 text-xs text-slate-600">
                                                            {{ $education->program_name }}
                                                        </div>
                                                    @endif
                                                    <div class="mt-2 text-xs text-slate-500">
                                                        {{ $education->status->label() }}
                                                        · {{ $education->start_date?->format('Y') }}–{{ $education->end_date ? $education->end_date->format('Y').($education->status === \App\Enums\EducationStatus::InProgress ? ' (ожидается)' : '') : 'н.в.' }}
                                                    </div>
                                                    @if ($education->description)
                                                        <p class="mt-2 border-t border-slate-100 pt-2 text-xs leading-5 text-slate-600 whitespace-pre-line">
                                                            {{ $education->description }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="mt-3 text-sm text-slate-500">
                                            Вуз или курсы ещё не добавлены. Нажмите «Редактировать» выше, чтобы указать место обучения.
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Блок "Баллы ЕГЭ" (показывается только при наличии баллов) --}}
                        @if ($subjectsCount > 0)
                            <div class="space-y-4">
                                <h3 class="text-lg font-bold tracking-tight text-slate-900">
                                    Баллы ЕГЭ
                                </h3>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-6">
                                    @foreach ($examResults as $index => $exam)
                                        <div
                                            class="{{ $this->examSubjectColSpanClass($index, $subjectsCount) }} rounded-xl border border-orange-200 bg-orange-50/80 px-5 py-5 min-h-[96px] flex items-center justify-between text-left"
                                        >
                                            <div>
                                                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                                    Предмет ЕГЭ
                                                </div>
                                                <div class="mt-1 text-base font-semibold text-slate-900">
                                                    {{ $exam->examSubject?->name }}
                                                </div>
                                            </div>
                                            <span class="text-3xl font-extrabold tracking-tight text-orange-500">
                                                {{ $exam->score }}
                                            </span>
                                        </div>
                                    @endforeach

                                    {{-- Блок суммы баллов в той же расширяемой сетке --}}
                                    <div class="{{ $this->examSumColSpanClass($subjectsCount) }} rounded-xl border border-orange-300 bg-orange-500 px-5 py-5 min-h-[96px] flex items-center justify-between text-white shadow-xs">
                                        <div>
                                            <div class="text-xs font-semibold uppercase tracking-wide text-orange-100">
                                                Итого ЕГЭ
                                            </div>
                                            <div class="mt-1 text-base font-bold">
                                                Сумма баллов
                                            </div>
                                        </div>
                                        <span class="text-3xl font-extrabold tracking-tight">
                                            {{ $examSum }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Блок "Олимпиады и достижения" + кнопка "+ Достижение" --}}
                        <div class="space-y-3 pt-2">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-lg font-bold tracking-tight text-slate-900">
                                    Олимпиады и достижения
                                </h3>

                                {{ $this->createAchievementAction }}
                            </div>

                            @if ($visiblePortfolio->isNotEmpty())
                                <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200">
                                    @foreach ($visiblePortfolio as $achievement)
                                        @php
                                            $subtitleParts = array_filter([
                                                $achievement->kind->label(),
                                                $achievement->detail?->result,
                                                $achievement->year ? (string) $achievement->year : null,
                                            ]);
                                        @endphp
                                        <div class="flex flex-wrap items-center justify-between gap-4 bg-white px-5 py-3.5">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-slate-900">
                                                    {{ $achievement->title }}
                                                </div>
                                                <div class="mt-0.5 text-xs text-slate-500">
                                                    <span class="font-medium text-emerald-700">{{ $achievement->kind->label() }}</span>
                                                    @if ($achievement->detail?->result)
                                                        <span> · {{ $achievement->detail->result }}</span>
                                                    @endif
                                                    @if ($achievement->year)
                                                        <span> · {{ $achievement->year }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <button
                                                type="button"
                                                wire:click="mountAction('viewAchievement', { achievement: {{ $achievement->id }} })"
                                                class="cursor-pointer text-sm font-medium text-orange-600 transition hover:text-orange-700 hover:underline"
                                            >
                                                Открыть детали
                                            </button>
                                        </div>
                                    @endforeach
                                </div>

                                @if ($portfolioAchievements->count() > 4)
                                    <div class="flex justify-center pt-2">
                                        <button
                                            type="button"
                                            wire:click="toggleShowAllPortfolio"
                                            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-5 py-2 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50"
                                        >
                                            {{ $showAllPortfolio ? 'Скрыть' : 'Показать все' }}
                                        </button>
                                    </div>
                                @endif
                            @else
                                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-500">
                                    Подтверждённых олимпиад, проектов и сертификатов пока нет.
                                </div>
                            @endif
                        </div>
                    </div>
                @elseif ($activeTab === 'moderation' && ! $user->isAlumnus())
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">
                                    Достижения на проверке и отклонённые
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Достижения учеников публикуются после проверки администратором. При редактировании запись отправляется на проверку заново.
                                </p>
                            </div>
                            {{ $this->createAchievementAction }}
                        </div>

                        @if ($moderationQueue->isNotEmpty())
                            <div class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                                @foreach ($moderationQueue as $item)
                                    <div class="flex flex-col gap-3 bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-slate-900">{{ $item->title }}</span>
                                                <span @class([
                                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                    'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $item->moderation_status === \App\Enums\AchievementModerationStatus::Pending,
                                                    'bg-red-50 text-red-700 ring-1 ring-red-200' => $item->moderation_status === \App\Enums\AchievementModerationStatus::Rejected,
                                                ])>
                                                    {{ $item->moderation_status->label() }}
                                                </span>
                                            </div>

                                            <div class="text-xs text-slate-500">
                                                {{ $item->kind->label() }}
                                                @if ($item->detail?->result)
                                                    · {{ $item->detail->result }}
                                                @endif
                                                @if ($item->year)
                                                    · {{ $item->year }}
                                                @endif
                                            </div>

                                            @if ($item->moderation_status === \App\Enums\AchievementModerationStatus::Rejected && $item->rejection_reason)
                                                <div class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
                                                    <span class="font-semibold">Причина отклонения:</span> {{ $item->rejection_reason }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 items-center gap-2">
                                            <button
                                                type="button"
                                                wire:click="mountAction('editAchievement', { achievement: {{ $item->id }} })"
                                                class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                Редактировать
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="mountAction('deleteAchievement', { achievement: {{ $item->id }} })"
                                                class="cursor-pointer rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                                            >
                                                Удалить
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-sm text-slate-500">
                                Нет достижений, ожидающих проверки или отклонённых модератором.
                            </div>
                        @endif
                    </div>
                @elseif ($activeTab === 'requests')
                    <div class="space-y-6">
                        <div class="rounded-xl border border-orange-200 bg-orange-50/70 px-4 py-3 text-xs leading-5 text-orange-900">
                            При принятии запроса на контакты обе стороны добровольно и взаимно открывают свои контакты друг другу независимо от общей настройки видимости контактов.
                        </div>

                        @php
                            $profileUrlFor = static fn (?\App\Models\User $target): ?string => $target instanceof \App\Models\User && \Illuminate\Support\Facades\Gate::allows('view', $target)
                                ? route('profiles.show', $target)
                                : null;
                        @endphp

                        {{-- Входящие запросы --}}
                        <div class="space-y-3">
                            <h3 class="text-base font-bold text-slate-900">Входящие запросы</h3>

                            @if ($incomingRequests->isNotEmpty())
                                <div class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                                    @foreach ($incomingRequests as $request)
                                        <div class="flex flex-col gap-3 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @php
                                                        $senderProfileUrl = $profileUrlFor($request->fromUser);
                                                    @endphp
                                                    @if ($senderProfileUrl)
                                                        <a
                                                            href="{{ $senderProfileUrl }}"
                                                            class="font-semibold text-slate-900 transition hover:text-orange-600 hover:underline"
                                                        >
                                                            {{ $request->fromUser?->fullName() }}
                                                        </a>
                                                    @else
                                                        <span class="font-semibold text-slate-900">
                                                            {{ $request->fromUser?->fullName() }}
                                                        </span>
                                                    @endif
                                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                                        {{ $request->status->label() }}
                                                    </span>
                                                </div>

                                                @if ($request->status === \App\Enums\ContactRequestStatus::Accepted && $request->fromUser)
                                                    <div class="flex flex-wrap gap-3 pt-1 text-xs text-slate-600">
                                                        @forelse ($request->fromUser->contacts as $contact)
                                                            <span>
                                                                <span class="font-medium">{{ $contact->contactType?->label }}:</span>
                                                                {{ $formatContactValue($contact->contactType->value_type, $contact->value) }}
                                                            </span>
                                                        @empty
                                                            <span class="text-slate-400">Пользователь ещё не добавил контакты</span>
                                                        @endforelse
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="flex shrink-0 items-center gap-2">
                                                @if ($request->status === \App\Enums\ContactRequestStatus::Pending)
                                                    <button
                                                        type="button"
                                                        wire:click="acceptContactRequest({{ $request->id }})"
                                                        class="cursor-pointer rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                                    >
                                                        Принять
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="declineContactRequest({{ $request->id }})"
                                                        class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                    >
                                                        Отклонить
                                                    </button>
                                                @elseif ($request->status === \App\Enums\ContactRequestStatus::Accepted)
                                                    <button
                                                        type="button"
                                                        wire:click="mountAction('revokeContactRequest', { request: {{ $request->id }} })"
                                                        class="cursor-pointer rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                                                    >
                                                        Отозвать доступ
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-500">
                                    Входящих запросов пока нет.
                                </div>
                            @endif
                        </div>

                        {{-- Исходящие запросы --}}
                        <div class="space-y-3">
                            <h3 class="text-base font-bold text-slate-900">Исходящие запросы</h3>

                            @if ($outgoingRequests->isNotEmpty())
                                <div class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                                    @foreach ($outgoingRequests as $request)
                                        <div class="flex flex-col gap-3 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @php
                                                        $recipientProfileUrl = $profileUrlFor($request->toUser);
                                                    @endphp
                                                    @if ($recipientProfileUrl)
                                                        <a
                                                            href="{{ $recipientProfileUrl }}"
                                                            class="font-semibold text-slate-900 transition hover:text-orange-600 hover:underline"
                                                        >
                                                            {{ $request->toUser?->fullName() }}
                                                        </a>
                                                    @else
                                                        <span class="font-semibold text-slate-900">
                                                            {{ $request->toUser?->fullName() }}
                                                        </span>
                                                    @endif
                                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                                        {{ $request->status->label() }}
                                                    </span>
                                                </div>

                                                @if ($request->status === \App\Enums\ContactRequestStatus::Accepted && $request->toUser)
                                                    <div class="flex flex-wrap gap-3 pt-1 text-xs text-slate-600">
                                                        @forelse ($request->toUser->contacts as $contact)
                                                            <span>
                                                                <span class="font-medium">{{ $contact->contactType?->label }}:</span>
                                                                {{ $formatContactValue($contact->contactType->value_type, $contact->value) }}
                                                            </span>
                                                        @empty
                                                            <span class="text-slate-400">Пользователь ещё не добавил контакты</span>
                                                        @endforelse
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="flex shrink-0 items-center gap-2">
                                                @if ($request->status === \App\Enums\ContactRequestStatus::Pending)
                                                    <button
                                                        type="button"
                                                        wire:click="cancelContactRequest({{ $request->id }})"
                                                        class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                    >
                                                        Отменить
                                                    </button>
                                                @elseif ($request->status === \App\Enums\ContactRequestStatus::Accepted)
                                                    <button
                                                        type="button"
                                                        wire:click="mountAction('revokeContactRequest', { request: {{ $request->id }} })"
                                                        class="cursor-pointer rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                                                    >
                                                        Отозвать доступ
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-500">
                                    Исходящих запросов пока нет.
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
