<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="page-title">Клиенты</h2>
            <a href="{{ route('clients.create') }}" class="link text-sm">Новый клиент</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="panel overflow-hidden">
                <div class="p-6 text-navy-800">
                    @if ($clients->isEmpty())
                        <p>Клиентов пока нет.</p>
                    @else
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="py-2">Название</th>
                                    <th class="py-2">Телефон</th>
                                    <th class="py-2 text-right">Объекты</th>
                                    <th class="py-2 hidden md:table-cell"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clients as $client)
                                    <tr class="border-b">
                                        <td class="py-2 pr-2">
                                            <a href="{{ route('clients.edit', $client) }}" class="link md:hidden">{{ $client->name }}</a>
                                            <span class="hidden md:inline">{{ $client->name }}</span>
                                        </td>
                                        <td class="py-2 pr-2 whitespace-nowrap">{{ $client->phone }}</td>
                                        <td class="py-2 text-right">{{ $client->sites_count }}</td>
                                        <td class="hidden md:table-cell py-2 text-right">
                                            <a href="{{ route('clients.edit', $client) }}" class="link">Открыть</a>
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
