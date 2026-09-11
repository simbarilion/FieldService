<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h1 class="font-display text-2xl text-navy-800 mb-6">Вход</h1>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Эл. почта" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Пароль" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-navy-200 text-navy-700 shadow-sm focus:ring-navy-500" name="remember">
                <span class="ms-2 text-sm text-navy-600">Запомнить меня</span>
            </label>
        </div>

        <div class="flex items-center justify-between gap-3 mt-6">
            @if (Route::has('password.request'))
                <a class="text-sm text-navy-600 hover:text-navy-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-navy-400" href="{{ route('password.request') }}">
                    Забыли пароль?
                </a>
            @endif

            <x-primary-button class="ms-auto">
                Войти
            </x-primary-button>
        </div>
    </form>

    @if (\App\Models\User::query()->doesntExist())
        <a
            href="{{ route('register') }}"
            class="mt-6 inline-flex w-full items-center justify-center rounded-full border border-navy-200 bg-white/80 px-5 py-2.5 text-sm font-semibold tracking-wide text-navy-800 shadow-sm hover:bg-paper focus:outline-none focus:ring-2 focus:ring-sky focus:ring-offset-2"
        >
            Регистрация
        </a>
    @endif
</x-guest-layout>
