<x-guest-layout>
    <h1 class="font-display text-xl font-semibold text-navy-900 mb-2">Сброс пароля</h1>
    <p class="mb-6 text-sm text-navy-600">
        Укажите почту — отправим ссылку для нового пароля.
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Эл. почта" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button>
                Отправить ссылку
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
