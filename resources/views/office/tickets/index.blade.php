<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="page-title">Заявки</h2>
            <a href="{{ route('tickets.create') }}" class="link text-sm">Новая заявка</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4 min-w-0">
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
                    <span class="ticket-date-face md:hidden">
                        <span>{{ request('date') ? \Illuminate\Support\Carbon::parse(request('date'))->format('d.m.Y') : 'Дата' }}</span>
                        <svg class="h-5 w-5 shrink-0 text-navy-500" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M6 8l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <input type="date" name="date" value="{{ request('date') }}" class="ticket-date-input">
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))>
                    Только просроченные
                </label>
                <button class="sm:col-span-4 text-left link">Фильтровать</button>
            </form>

            <div class="panel tickets-table-wrap p-2 md:p-6 min-w-0">
                <table class="tickets-table w-full text-left">
                    <thead>
                        <tr class="border-b">
                            <th>Номер</th>
                            <th>План</th>
                            <th>Клиент</th>
                            <th>Статус</th>
                            <th>Специалист</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr class="border-b">
                                <td>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="link">{{ $ticket->number }}</a>
                                </td>
                                <td>
                                    <span class="md:hidden">{{ $ticket->planned_at->format('d.m H:i') }}</span>
                                    <span class="hidden md:inline">{{ $ticket->planned_at->format('d.m.Y H:i') }}</span>
                                </td>
                                <td>{{ $ticket->client->name }}</td>
                                <td>
                                    {{ $ticket->status->label() }}
                                    @if ($ticket->isOverdue())
                                        <span class="text-red-600">Просрочена</span>
                                    @endif
                                </td>
                                <td>{{ $ticket->specialist?->name }}</td>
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
