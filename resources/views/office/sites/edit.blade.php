<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Объект</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('sites.update', $site) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="address" value="Адрес" />
                        <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $site->address)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('address')" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="lat" value="Широта" />
                            <x-text-input id="lat" name="lat" type="text" class="mt-1 block w-full" :value="old('lat', $site->lat)" />
                        </div>
                        <div>
                            <x-input-label for="lng" value="Долгота" />
                            <x-text-input id="lng" name="lng" type="text" class="mt-1 block w-full" :value="old('lng', $site->lng)" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" value="Комментарий" />
                        <textarea id="notes" name="notes" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $site->notes) }}</textarea>
                    </div>

                    <x-primary-button>Сохранить объект</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
