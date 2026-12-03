@php
    $user = auth()->user();
    $isHome = request()->routeIs('home');
    $isCabinet = request()->is('cabinet*');
    $isAdmin = request()->is('admin*');
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <div class="flex items-center gap-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-base font-bold tracking-tight text-slate-900">
                <img
                    src="{{ asset('images/fms-logo.jpg') }}"
                    alt="ФМШ"
                    style="height: 2rem; width: 2rem; object-fit: contain;"
                    class="h-8 w-8 shrink-0 rounded-md object-contain"
                >
                <span>ФМШ Достижения</span>
            </a>

            <nav class="flex items-center gap-5 text-sm font-medium">
                <a
                    href="{{ route('home') }}"
                    @class([
                        'border-b-2 py-1 transition',
                        'border-orange-500 text-slate-900' => $isHome,
                        'border-transparent text-slate-600 hover:text-slate-900' => ! $isHome,
                    ])
                >
                    Лента
                </a>

                @if ($user instanceof \App\Models\User)
                    <a
                        href="{{ url('/cabinet') }}"
                        @class([
                            'border-b-2 py-1 transition',
                            'border-orange-500 text-slate-900' => $isCabinet,
                            'border-transparent text-slate-600 hover:text-slate-900' => ! $isCabinet,
                        ])
                    >
                        Кабинет
                    </a>

                    @if ($user->isAdmin())
                        <a
                            href="{{ url('/admin') }}"
                            @class([
                                'border-b-2 py-1 transition',
                                'border-orange-500 text-slate-900' => $isAdmin,
                                'border-transparent text-slate-600 hover:text-slate-900' => ! $isAdmin,
                            ])
                        >
                            Модерация
                        </a>
                    @endif
                @endif
            </nav>
        </div>

        <div class="flex items-center gap-4 text-sm font-medium text-slate-600">
            @if ($user instanceof \App\Models\User)
                <a href="{{ url('/cabinet') }}" class="inline-flex items-center gap-2.5 text-slate-800 transition hover:text-slate-950">
                    <x-user-avatar :user="$user" size="sm" />
                    <span class="hidden sm:inline">{{ $user->fullName() }}</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="cursor-pointer rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                        Выйти
                    </button>
                </form>
            @else
                <a
                    href="{{ route('login') }}"
                    class="rounded-lg bg-orange-500 px-3.5 py-1.5 text-sm font-semibold text-white transition hover:bg-orange-600"
                >
                    Войти
                </a>
            @endif
        </div>
    </div>
</header>
