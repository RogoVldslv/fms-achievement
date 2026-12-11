@php
    /** @var \App\Models\User $profile */
    $statusLabel = $profile->membership_type?->label() ?? $profile->role->label();
    $membershipBadgeParts = array_filter([
        $statusLabel,
        $profile->school_graduation_year ? 'Выпуск '.$profile->school_graduation_year : null,
    ]);
    $examResults = $profile->examResults;
    $subjectsCount = $examResults->count();
    $examSum = (int) $examResults->sum('score');
    $isMutualAccepted = $activeContactRequest?->status === \App\Enums\ContactRequestStatus::Accepted;
@endphp

<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $statusMessage }}
        </div>
    @endif

    <div>
        <a
            href="{{ route('home') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-slate-900"
        >
            &larr; Назад к ленте
        </a>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Левая карточка профиля --}}
        <div class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xs lg:col-span-4">
            <x-user-avatar :user="$profile" size="lg" />

            <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">
                {{ $profile->fullName() }}
            </h1>

            @if ($membershipBadgeParts !== [])
                <span class="mt-2 inline-flex items-center rounded-md bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 ring-1 ring-orange-200/70">
                    {{ implode(' · ', $membershipBadgeParts) }}
                </span>
            @endif
        </div>

        {{-- Правая карточка контактов --}}
        <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">
                    Контакты
                </h2>

                @if ($isMutualAccepted)
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                        Взаимный обмен контактами открыт
                    </span>
                @endif
            </div>

            <div class="mt-5">
                @if ($canViewContacts)
                    @if ($profile->contacts->isNotEmpty())
                        <div class="space-y-3 text-sm">
                            @foreach ($profile->contacts as $contact)
                                @php
                                    $href = $contact->href();
                                    $displayValue = $contact->formattedValue();
                                @endphp
                                <div class="grid grid-cols-12 items-baseline gap-2">
                                    <span class="col-span-4 text-slate-500">
                                        {{ $contact->contactType?->label }}:
                                    </span>
                                    <span class="col-span-8 break-all font-medium text-slate-900">
                                        @if ($href)
                                            <a
                                                href="{{ $href }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-orange-600 hover:underline"
                                            >
                                                {{ $displayValue }}
                                            </a>
                                        @else
                                            {{ $displayValue }}
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-500">
                            Участник ещё не добавил контакты.
                        </div>
                    @endif
                @elseif (! ($viewer instanceof \App\Models\User))
                    <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm text-slate-600">
                        <p>Контакты скрыты настройками приватности.</p>
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center rounded-lg bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600"
                        >
                            Войти, чтобы увидеть контакты или отправить запрос
                        </a>
                    </div>
                @else
                    <div class="space-y-4">
                        @error('contact_request')
                            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                                {{ $message }}
                            </div>
                        @enderror

                        @if ($activeContactRequest?->status === \App\Enums\ContactRequestStatus::Pending)
                            @if ($activeContactRequest->from_user_id === $viewer->id)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm text-amber-900">
                                    <span>Запрос на обмен контактами отправлен и ожидает ответа.</span>
                                    <a href="{{ url('/cabinet') }}" class="text-xs font-semibold text-orange-700 hover:underline">
                                        Управлять в кабинете
                                    </a>
                                </div>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
                                    <span>Этот участник уже отправил вам входящий запрос на обмен контактами.</span>
                                    <a href="{{ url('/cabinet') }}" class="text-xs font-semibold text-emerald-800 underline">
                                        Ответить в кабинете
                                    </a>
                                </div>
                            @endif
                        @elseif ($canRequestContacts)
                            @if ($viewerHasPrivateContacts)
                                <div class="rounded-xl border border-orange-200 bg-orange-50/80 px-4 py-3 text-xs leading-5 text-orange-900">
                                    Ваши контакты сейчас скрыты, но при принятии запроса они откроются <span class="font-semibold">только для этого участника</span> (для остальных они останутся скрытыми). Его контакты также станут доступны вам.
                                </div>
                            @else
                                <div class="rounded-xl border border-orange-200 bg-orange-50/80 px-4 py-3 text-xs leading-5 text-orange-900">
                                    При принятии запроса стороны добровольно и взаимно открывают свои контакты друг другу — участник также увидит ваши контакты независимо от вашей настройки видимости.
                                </div>
                            @endif

                            <button
                                type="button"
                                wire:click="sendContactRequest"
                                wire:loading.attr="disabled"
                                class="inline-flex cursor-pointer items-center rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-orange-600 disabled:opacity-60"
                            >
                                Отправить запрос на контакты
                            </button>
                        @elseif ($viewerHasPrivateProfile && $recipientAcceptsContactRequests)
                            <div class="space-y-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-900">
                                <p>
                                    Чтобы отправлять запросы на обмен контактами, переведите видимость своего профиля в статус «Внутреннее комьюнити» или «Публичный».
                                </p>
                                <a
                                    href="{{ url('/cabinet') }}"
                                    class="inline-flex items-center rounded-lg bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600"
                                >
                                    Настроить профиль в кабинете
                                </a>
                            </div>
                        @else
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-600">
                                Участник скрыл контакты настройками приватности.
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Основная карточка: О себе, образование, баллы ЕГЭ, достижения --}}
    <div class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="border-b border-slate-100 pb-6">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                О себе
            </div>
            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-800">
                {{ $profile->bio ?: 'Информация «О себе» пока не заполнена.' }}
            </p>
        </div>

        @if ($profile->isAlumnus())
            <div class="border-b border-slate-100 pb-6">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Образование
                </div>

                @if ($profile->educations->isNotEmpty())
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($profile->educations as $education)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm">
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
                                    <p class="mt-2 whitespace-pre-line border-t border-slate-200/70 pt-2 text-xs leading-5 text-slate-600">
                                        {{ $education->description }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">
                        Информация о вузе или курсах пока не добавлена.
                    </p>
                @endif
            </div>
        @endif

        @if ($subjectsCount > 0)
            <div class="space-y-4 border-b border-slate-100 pb-6">
                <h2 class="text-lg font-bold tracking-tight text-slate-900">
                    Баллы ЕГЭ
                </h2>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-6">
                    @foreach ($examResults as $index => $exam)
                        @php
                            $colSpan = match ($subjectsCount) {
                                1 => 'sm:col-span-3',
                                2, 3 => 'sm:col-span-2',
                                4 => $index < 3 ? 'sm:col-span-2' : 'sm:col-span-3',
                                default => 'sm:col-span-2',
                            };
                        @endphp
                        <div class="{{ $colSpan }} flex min-h-[96px] items-center justify-between rounded-xl border border-orange-200 bg-orange-50/80 px-5 py-5">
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

                    @php
                        $sumColSpan = match ($subjectsCount) {
                            1 => 'sm:col-span-3',
                            2 => 'sm:col-span-2',
                            3 => 'sm:col-span-6',
                            4 => 'sm:col-span-3',
                            default => 'sm:col-span-2',
                        };
                    @endphp
                    <div class="{{ $sumColSpan }} flex min-h-[96px] items-center justify-between rounded-xl border border-orange-300 bg-orange-500 px-5 py-5 text-white shadow-xs">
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

        <div class="space-y-3">
            <h2 class="text-lg font-bold tracking-tight text-slate-900">
                Олимпиады и достижения
            </h2>

            @if ($profile->achievements->isNotEmpty())
                <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200">
                    @foreach ($profile->achievements as $achievement)
                        <div class="space-y-2 bg-white px-5 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-semibold text-slate-900">
                                    {{ $achievement->title }}
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 font-medium text-orange-700 ring-1 ring-orange-200">
                                        {{ $achievement->kind->label() }}
                                    </span>
                                    @if ($achievement->year)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700">
                                            {{ $achievement->year }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($achievement->detail?->result)
                                <div class="text-sm font-medium text-emerald-700">
                                    {{ $achievement->detail->result }}
                                </div>
                            @endif

                            @if ($achievement->description)
                                <p class="whitespace-pre-line text-sm leading-6 text-slate-600">
                                    {{ $achievement->description }}
                                </p>
                            @endif

                            @if ($achievement->evidence->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                                    @foreach ($achievement->evidence as $item)
                                        @if ($item->url)
                                            <a
                                                href="{{ $item->url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-orange-600 underline hover:text-orange-700"
                                            >
                                                {{ $item->url }}
                                            </a>
                                        @endif
                                        @if ($item->file_path)
                                            <a
                                                href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->file_path) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-100"
                                            >
                                                Открыть файл
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-500">
                    Подтверждённых олимпиад, проектов и сертификатов пока нет.
                </div>
            @endif
        </div>
    </div>
</div>
