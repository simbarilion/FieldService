<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Новый клиент</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="panel overflow-hidden p-6">
                <form method="POST" action="{{ route('clients.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="name" value="Название" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="phone" value="Телефон" />
                        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" />
                        <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Комментарий" />
                        <textarea id="notes" name="notes" class="mt-1 block w-full border-navy-200 focus:border-navy-500 focus:ring-navy-500 rounded-xl shadow-sm">{{ old('notes') }}</textarea>
                    </div>

                    <x-primary-button>Сохранить</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
