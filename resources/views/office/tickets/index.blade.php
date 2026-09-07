<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Заявки</h2>
            <a href="{{ route('tickets.create') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Новая заявка</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('tickets.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 grid gap-3 sm:grid-cols-4 text-sm">
                <select name="status" class="rounded-md border-gray-300">
                    <option value="">Все статусы</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select name="specialist_id" class="rounded-md border-gray-300">
                    <option value="">Все специалисты</option>
                    @foreach ($specialists as $specialist)
                        <option value="{{ $specialist->id }}" @selected((string) request('specialist_id') === (string) $specialist->id)>{{ $specialist->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ request('date') }}" class="rounded-md border-gray-300">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))>
                    Только просроченные
                </label>
                <button class="sm:col-span-4 text-left text-indigo-600">Фильтровать</button>
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2">Номер</th>
                            <th class="py-2">План</th>
                            <th class="py-2">Клиент</th>
                            <th class="py-2">Статус</th>
                            <th class="py-2">Специалист</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr class="border-b">
                                <td class="py-2">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="text-indigo-600">{{ $ticket->number }}</a>
                                </td>
                                <td class="py-2">{{ $ticket->planned_at->format('d.m.Y H:i') }}</td>
                                <td class="py-2">{{ $ticket->client->name }}</td>
                                <td class="py-2">
                                    {{ $ticket->status->label() }}
                                    @if ($ticket->isOverdue())
                                        <span class="text-red-600">Просрочена</span>
                                    @endif
                                </td>
                                <td class="py-2">{{ $ticket->specialist?->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-gray-500">Заявок нет.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-office-layout>
