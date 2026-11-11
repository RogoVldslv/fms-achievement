<x-layouts.app title="Вход">
    <div class="mx-auto max-w-md pt-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <div class="mb-6 flex items-center gap-3">
                <span class="inline-flex h-9 items-center justify-center rounded-lg bg-orange-500 px-2.5 text-sm font-extrabold text-white shadow-xs">
                    ФМШ
                </span>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Вход в аккаунт</h1>
                    <p class="text-xs text-slate-500">Используйте логин и пароль, выданные школой</p>
                </div>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="user@fms.edu.ru"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Пароль</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600 select-none cursor-pointer">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500"
                        >
                        <span>Запомнить меня</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full cursor-pointer rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-orange-600 focus:ring-2 focus:ring-orange-500/30 focus:outline-none"
                >
                    Войти
                </button>
            </form>

            <p class="mt-5 border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">
                Для входы в личный кабинет вы должны быть выпускником или учеником школы.
            </p>
        </div>
    </div>
</x-layouts.app>
