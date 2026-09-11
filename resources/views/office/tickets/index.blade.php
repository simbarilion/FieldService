<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="page-title">Заявки</h2>
            <a href="{{ route('tickets.create') }}" class="link text-sm">Новая заявка</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('tickets.index') }}" class="panel p-4 grid gap-3 sm:grid-cols-4 text-sm">
                <select name="status" class="rounded-xl border-navy-200">
                    <option value="">Все статусы</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select name="specialist_id" class="rounded-xl border-navy-200">
                    <option value="">Все специалисты</option>
                    @foreach ($specialists as $specialist)
                        <option value="{{ $specialist->id }}" @selected((string) request('specialist_id') === (string) $specialist->id)>{{ $specialist->name }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-navy-200 bg-white px-3 md:block md:border-0 md:bg-transparent md:p-0">
                    <span class="shrink-0 text-navy-500 md:hidden">Дата</span>
                    <input type="date" name="date" value="{{ request('date') }}" class="min-w-0 flex-1 border-0 bg-transparent p-2 md:w-full md:rounded-xl md:border md:border-navy-200">
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))>
                    Только просроченные
                </label>
                <button class="sm:col-span-4 text-left link">Фильтровать</button>
            </form>

            <div class="panel overflow-x-auto p-4 md:overflow-hidden md:p-6">
                <table class="w-full text-left text-xs md:text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-2">Номер</th>
                            <th class="py-2 pr-2">План</th>
                            <th class="py-2 pr-2">Клиент</th>
                            <th class="py-2 pr-2">Статус</th>
                            <th class="py-2">Специалист</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr class="border-b">
                                <td class="py-2 pr-2">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="link">{{ $ticket->number }}</a>
                                </td>
                                <td class="py-2 pr-2 whitespace-nowrap">
                                    <span class="md:hidden">{{ $ticket->planned_at->format('d.m H:i') }}</span>
                                    <span class="hidden md:inline">{{ $ticket->planned_at->format('d.m.Y H:i') }}</span>
                                </td>
                                <td class="py-2 pr-2">{{ $ticket->client->name }}</td>
                                <td class="py-2 pr-2">
                                    {{ $ticket->status->label() }}
                                    @if ($ticket->isOverdue())
                                        <span class="text-red-600">Просрочена</span>
                                    @endif
                                </td>
                                <td class="py-2">{{ $ticket->specialist?->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-navy-500">Заявок нет.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-office-layout>
