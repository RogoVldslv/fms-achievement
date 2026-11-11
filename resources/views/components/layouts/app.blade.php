@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' — '.config('app.name', 'FMS History') : config('app.name', 'FMS History') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-base font-bold tracking-tight text-slate-900">
                    <span class="inline-flex h-7 items-center justify-center rounded-md bg-orange-500 px-2 text-xs font-extrabold text-white shadow-xs">
                        ФМШ
                    </span>
                    <span>ФМШ Достижения</span>
                </a>

                <a
                    href="{{ route('home') }}"
                    class="text-sm font-medium {{ request()->routeIs('home') ? 'border-b-2 border-orange-500 pb-0.5 text-slate-900' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Лента
                </a>
            </div>

            <nav class="flex items-center gap-4 text-sm font-medium text-slate-600">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="rounded-lg bg-orange-500 px-3 py-1.5 text-white transition hover:bg-orange-600">
                            Админка
                        </a>
                    @endif
                    <a href="{{ url('/cabinet') }}" class="inline-flex items-center gap-2 text-slate-700 hover:text-slate-900">
                        <span>{{ auth()->user()->fullName() }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer text-slate-500 transition hover:text-slate-900">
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
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
            {{ config('app.name', 'FMS History') }} &middot; Сообщество учеников и выпускников школы
        </div>
    </footer>
</body>
</html>
