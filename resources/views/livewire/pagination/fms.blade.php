@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
@endphp

@if ($paginator->hasPages())
    <nav
        role="navigation"
        aria-label="Навигация по страницам"
        class="rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-xs sm:px-5"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            {{-- Сводка результатов --}}
            <div class="text-xs text-slate-500">
                Показано
                <span class="font-semibold text-slate-800">{{ number_format((int) $paginator->firstItem(), 0, ',', ' ') }}–{{ number_format((int) $paginator->lastItem(), 0, ',', ' ') }}</span>
                из
                <span class="font-semibold text-slate-800">{{ number_format($paginator->total(), 0, ',', ' ') }}</span>
                <span class="hidden md:inline text-slate-400">
                    · Страница {{ $currentPage }} из {{ $lastPage }}
                </span>
            </div>

            {{-- Мобильная пагинация --}}
            <div class="flex items-center justify-between gap-2 sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-100 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">
                        &larr; Назад
                    </span>
                @else
                    <button
                        type="button"
                        wire:click="previousPage('{{ $paginator->getPageName() }}')"
                        x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                    >
                        &larr; Назад
                    </button>
                @endif

                <span class="text-xs font-semibold text-slate-700">
                    {{ $currentPage }} / {{ $lastPage }}
                </span>

                @if ($paginator->hasMorePages())
                    <button
                        type="button"
                        wire:click="nextPage('{{ $paginator->getPageName() }}')"
                        x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                    >
                        Вперёд &rarr;
                    </button>
                @else
                    <span class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-100 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">
                        Вперёд &rarr;
                    </span>
                @endif
            </div>

            {{-- Десктопная пагинация с окном страниц и быстрым переходом --}}
            <div class="hidden sm:flex sm:flex-wrap sm:items-center sm:gap-2">
                <div class="flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span
                            aria-disabled="true"
                            aria-label="Предыдущая страница"
                            class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-100 bg-slate-50 text-xs text-slate-300"
                        >
                            &lsaquo;
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            aria-label="Предыдущая страница"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                        >
                            &lsaquo;
                        </button>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="inline-flex h-8 min-w-6 items-center justify-center px-1 text-xs font-medium text-slate-400 select-none">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page === $currentPage)
                                    <span
                                        aria-current="page"
                                        class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-orange-500 px-2.5 text-xs font-semibold text-white shadow-xs"
                                    >
                                        {{ $page }}
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        wire:key="paginator-page-{{ $page }}"
                                        wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                        x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                        class="inline-flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                                    >
                                        {{ $page }}
                                    </button>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <button
                            type="button"
                            wire:click="nextPage('{{ $paginator->getPageName() }}')"
                            x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            aria-label="Следующая страница"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                        >
                            &rsaquo;
                        </button>
                    @else
                        <span
                            aria-disabled="true"
                            aria-label="Следующая страница"
                            class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-100 bg-slate-50 text-xs text-slate-300"
                        >
                            &rsaquo;
                        </span>
                    @endif
                </div>

                @if ($lastPage > 5)
                    <form
                        wire:submit="goToInputPage({{ $lastPage }})"
                        x-on:submit="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="flex items-center gap-1.5 border-l border-slate-200 pl-2.5"
                    >
                        <label for="jump_to_page" class="text-xs text-slate-500">Стр.</label>
                        <input
                            id="jump_to_page"
                            type="number"
                            min="1"
                            max="{{ $lastPage }}"
                            wire:model="jumpToPage"
                            placeholder="{{ $currentPage }}"
                            class="h-8 w-16 rounded-lg border border-slate-200 bg-white px-2 text-center text-xs text-slate-900 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                        >
                        <button
                            type="submit"
                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50 hover:text-orange-700"
                        >
                            Перейти
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </nav>
@endif
