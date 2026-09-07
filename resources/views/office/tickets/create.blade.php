<x-office-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Новая заявка</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('tickets.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="client_id" value="Клиент" />
                        <select id="client_id" name="client_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            <option value="">Выберите клиента</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected((string) old('client_id') === (string) $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('client_id')" />
                    </div>

                    <div>
                        <x-input-label for="site_id" value="Объект" />
                        <select id="site_id" name="site_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            <option value="">Выберите объект</option>
                            @foreach ($sites as $site)
                                <option value="{{ $site->id }}" data-client="{{ $site->client_id }}" @selected((string) old('site_id') === (string) $site->id)>
                                    {{ $site->client->name }} — {{ $site->address }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('site_id')" />
                    </div>

                    <div>
                        <x-input-label for="work_type_id" value="Тип работ" />
                        <select id="work_type_id" name="work_type_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @foreach ($workTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) old('work_type_id') === (string) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="planned_at" value="План" />
                        <x-text-input id="planned_at" name="planned_at" type="datetime-local" class="mt-1 block w-full" :value="old('planned_at')" required />
                    </div>

                    <div>
                        <x-input-label for="description" value="Описание" />
                        <textarea id="description" name="description" class="mt-1 block w-full rounded-md border-gray-300" required>{{ old('description') }}</textarea>
                    </div>

                    <x-primary-button>Создать заявку</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-office-layout>
