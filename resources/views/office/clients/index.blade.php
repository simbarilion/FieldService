<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Клиенты</h2>
            <a href="{{ route('clients.create') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Новый клиент</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if ($clients->isEmpty())
                        <p>Клиентов пока нет.</p>
                    @else
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="py-2">Название</th>
                                    <th class="py-2">Телефон</th>
                                    <th class="py-2">Объекты</th>
                                    <th class="py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clients as $client)
                                    <tr class="border-b">
                                        <td class="py-2">{{ $client->name }}</td>
                                        <td class="py-2">{{ $client->phone }}</td>
                                        <td class="py-2">{{ $client->sites_count }}</td>
                                        <td class="py-2 text-right">
                                            <a href="{{ route('clients.edit', $client) }}" class="text-indigo-600">Открыть</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
