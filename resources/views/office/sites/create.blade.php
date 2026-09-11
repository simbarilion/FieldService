<form method="POST" action="{{ route('clients.sites.store', $client) }}" class="space-y-4">
    @csrf

    <div>
        <x-input-label for="address" value="Адрес" />
        <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address')" required />
        <x-input-error class="mt-2" :messages="$errors->get('address')" />
    </div>

    <div class="hidden md:grid grid-cols-2 gap-4">
        <div>
            <x-input-label for="lat" value="Широта" />
            <x-text-input id="lat" name="lat" type="text" class="mt-1 block w-full" :value="old('lat')" />
        </div>
        <div>
            <x-input-label for="lng" value="Долгота" />
            <x-text-input id="lng" name="lng" type="text" class="mt-1 block w-full" :value="old('lng')" />
        </div>
    </div>

    <div>
        <x-input-label for="notes" value="Комментарий" />
        <textarea id="notes" name="notes" class="mt-1 block w-full border-navy-200 focus:border-navy-500 focus:ring-navy-500 rounded-xl shadow-sm">{{ old('notes') }}</textarea>
    </div>

    <x-primary-button>Добавить объект</x-primary-button>
</form>
