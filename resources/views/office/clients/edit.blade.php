<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $client->name }}</h2>
    </x-slot>

    <div class="py-12 space-y-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('clients.update', $client) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="name" value="Название" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $client->name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="phone" value="Телефон" />
                        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $client->phone)" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Комментарий" />
                        <textarea id="notes" name="notes" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $client->notes) }}</textarea>
                    </div>

                    <x-primary-button>Сохранить клиента</x-primary-button>
                </form>
            </div>
        </div>

        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="font-medium">Объекты</h3>

                @forelse ($client->sites as $site)
                    <div class="flex justify-between border-b py-2 text-sm">
                        <span>{{ $site->address }}</span>
                        <a href="{{ route('sites.edit', $site) }}" class="text-indigo-600">Изменить</a>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Объектов пока нет.</p>
                @endforelse

                <h4 class="font-medium pt-4">Добавить объект</h4>
                @include('office.sites.create', ['client' => $client])
            </div>
        </div>
    </div>
</x-app-layout>
