@php
    $hasActiveFilters = collect($filters)->filter(static fn (mixed $value): bool => filled($value))->isNotEmpty();
@endphp

<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Лента участников ФМШ
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-slate-600">
                    Профили учеников и выпускников школы: подтверждённые достижения, результаты ЕГЭ, вузы и безопасный обмен контактами.
                </p>
            </div>

            <div class="text-xs font-medium text-slate-500">
                Найдено профилей: <span class="font-bold text-slate-900">{{ $members->total() }}</span>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <label for="search" class="block text-xs font-medium text-slate-500">Поиск</label>
                <input
                    id="search"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Имя, фамилия, достижение или результат..."
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="graduation_year" class="block text-xs font-medium text-slate-500">Год выпуска</label>
                <select
                    id="graduation_year"
                    wire:model.live="graduationYear"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                >
                    <option value="">Все годы</option>
                    @foreach ($graduationYears as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="exam_subject_id" class="block text-xs font-medium text-slate-500">Предмет ЕГЭ</label>
                <select
                    id="exam_subject_id"
                    wire:model.live="examSubjectId"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                >
                    <option value="">Все предметы</option>
                    @foreach ($examSubjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($hasActiveFilters)
                <div class="flex items-center justify-between lg:col-span-12">
                    <span wire:loading class="text-xs text-slate-500">
                        Обновление...
                    </span>
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="ml-auto inline-flex cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Сбросить фильтры
                    </button>
                </div>
            @endif
        </div>
    </section>

    @if ($members->isNotEmpty())
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($members as $member)
                @php
                    $statusLabel = $member->membership_type?->label() ?? $member->role->label();
                    $badgeParts = array_filter([
                        $statusLabel,
                        $member->school_graduation_year ? 'Выпуск '.$member->school_graduation_year : null,
                    ]);
                    $primaryEducation = $member->isAlumnus()
                        ? ($member->educations->firstWhere('kind', \App\Enums\EducationKind::University) ?? $member->educations->first())
                        : null;
                    $examSum = (int) $member->examResults->sum('score');
                    $cardAchievements = $this->cardAchievementsFor($member);
                @endphp

                <article wire:key="member-card-{{ $member->id }}" class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-orange-200 hover:shadow-md">
                    <a href="{{ route('profiles.show', $member) }}" class="mx-auto block w-60 max-w-full overflow-hidden rounded-xl">
                        <x-user-avatar :user="$member" size="card" />
                    </a>

                    <div class="mt-3 flex-1 space-y-2">
                        <div>
                            <a href="{{ route('profiles.show', $member) }}" class="text-base font-bold tracking-tight text-slate-900 hover:text-orange-600">
                                {{ $member->fullName() }}
                            </a>

                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-md bg-orange-50 px-2 py-0.5 text-xs font-medium text-orange-700 ring-1 ring-orange-200/70">
                                    {{ implode(' · ', $badgeParts) }}
                                </span>
                            </div>
                        </div>

                        @if ($member->isAlumnus())
                            @if ($primaryEducation || $member->examResults->isNotEmpty() || $cardAchievements['visible']->isNotEmpty())
                                <div class="space-y-2 border-t border-slate-100 pt-2 text-xs">
                                    @if ($primaryEducation)
                                        <div class="truncate">
                                            <span class="font-semibold text-slate-900">{{ $primaryEducation->organization_name }}</span>
                                            @if ($primaryEducation->program_name)
                                                <span class="text-slate-500"> · {{ $primaryEducation->program_name }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($member->examResults->isNotEmpty())
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                                <span>ЕГЭ</span>
                                                <span class="text-orange-600">Сумма: {{ $examSum }}</span>
                                            </div>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($member->examResults as $exam)
                                                    <span class="inline-flex items-center gap-1 rounded border border-orange-200 bg-orange-50/70 px-1.5 py-0.5 text-[11px] font-medium text-slate-800">
                                                        <span>{{ $exam->examSubject?->name }}</span>
                                                        <span class="font-bold text-orange-600">{{ $exam->score }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($cardAchievements['visible']->isNotEmpty())
                                        <div @class(['space-y-1.5', 'border-t border-slate-100 pt-2' => $primaryEducation || $member->examResults->isNotEmpty()])>
                                            <x-catalog-card-achievements
                                                :visible="$cardAchievements['visible']"
                                                :peek="$cardAchievements['peek']"
                                                :remaining-count="$cardAchievements['remainingCount']"
                                            />
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @elseif ($member->isPupil())
                            <div class="space-y-1.5 border-t border-slate-100 pt-2">
                                <x-catalog-card-achievements
                                    :visible="$cardAchievements['visible']"
                                    :peek="$cardAchievements['peek']"
                                    :remaining-count="$cardAchievements['remainingCount']"
                                    empty-text="Подтверждённых достижений пока нет."
                                />
                            </div>
                        @elseif ($member->bio)
                            <div class="border-t border-slate-100 pt-2">
                                <p class="line-clamp-2 text-xs leading-5 text-slate-600">
                                    {{ $member->bio }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-3 border-t border-slate-100 pt-2.5">
                        <a
                            href="{{ route('profiles.show', $member) }}"
                            class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                        >
                            Открыть профиль
                        </a>
                    </div>
                </article>
            @endforeach
        </section>

        <div>
            {{ $members->onEachSide(1)->links('livewire.pagination.fms') }}
        </div>
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="text-base font-semibold text-slate-900">Участники не найдены</h2>
            <p class="mt-1 text-sm text-slate-500">
                Попробуйте изменить параметры поиска или сбросить выбранные фильтры.
            </p>
        </section>
    @endif
</div>
