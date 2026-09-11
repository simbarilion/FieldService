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
                <label class="relative block">
                    <span class="pointer-events-none absolute inset-y-0 left-3 z-10 flex items-center text-sm text-navy-800 md:hidden">{{ request('date') ? \Illuminate\Support\Carbon::parse(request('date'))->format('d.m.Y') : 'Дата' }}</span>
                    <input type="date" name="date" value="{{ request('date') }}" class="ticket-date-input">
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))>
                    Только просроченные
                </label>
                <button class="sm:col-span-4 text-left link">Фильтровать</button>
            </form>

            <div class="panel overflow-hidden p-3 md:p-6">
                <table class="w-full text-left text-[11px] leading-snug md:text-sm max-md:table-fixed">
                    <thead>
                        <tr class="border-b">
                            <th class="py-2 pr-1.5 md:pr-2 max-md:w-[14%]">Номер</th>
                            <th class="py-2 pr-1.5 md:pr-2 max-md:w-[22%]">План</th>
                            <th class="py-2 pr-1.5 md:pr-2 max-md:w-[24%]">Клиент</th>
                            <th class="py-2 pr-1.5 md:pr-2 max-md:w-[22%]">Статус</th>
                            <th class="py-2 max-md:w-[18%]">Специалист</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr class="border-b">
                                <td class="py-2 pr-1.5">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="link">{{ $ticket->number }}</a>
                                </td>
                                <td class="py-2 pr-1.5">
                                    <span class="md:hidden">{{ $ticket->planned_at->format('d.m H:i') }}</span>
                                    <span class="hidden md:inline">{{ $ticket->planned_at->format('d.m.Y H:i') }}</span>
                                </td>
                                <td class="py-2 pr-1.5 break-words">{{ $ticket->client->name }}</td>
                                <td class="py-2 pr-1.5">
                                    {{ $ticket->status->label() }}
                                    @if ($ticket->isOverdue())
                                        <span class="text-red-600">Просрочена</span>
                                    @endif
                                </td>
                                <td class="py-2 break-words">{{ $ticket->specialist?->name }}</td>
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
