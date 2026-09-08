<x-office-layout>
    <x-slot name="header">
        <h2 class="page-title">Сегодня</h2>
    </x-slot>

    @php
        $freeCount = $specialists->filter(fn ($row) => $row['presence'] === \App\Enums\SpecialistPresence::Free)->count();
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">Новых заявок</p>
                    <p class="font-display mt-1 text-3xl text-navy-800">{{ $metrics['new'] }}</p>
                </div>
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">В работе</p>
                    <p class="font-display mt-1 text-3xl text-navy-800">{{ $metrics['in_work'] }}</p>
                </div>
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">Завершено</p>
                    <p class="font-display mt-1 text-3xl text-navy-800">{{ $metrics['closed'] }}</p>
                </div>
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">Просрочено</p>
                    <p class="font-display mt-1 text-3xl text-red-700">{{ $metrics['overdue'] }}</p>
                </div>
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">Ожидают акт</p>
                    <p class="font-display mt-1 text-3xl text-navy-800">{{ $queues['awaiting_act_count'] }}</p>
                </div>
                <div class="panel p-5">
                    <p class="text-sm text-navy-500">На сегодня</p>
                    <p class="font-display mt-1 text-3xl text-navy-800">{{ $queues['planned_today'] }}</p>
                    <p class="mt-1 text-xs text-navy-500">Свободны {{ $freeCount }} из {{ $specialists->count() }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="panel p-6">
                    <h3 class="font-display text-lg text-navy-800 mb-4">Просроченные</h3>
                    <ul class="space-y-3 text-sm">
                        @forelse ($queues['overdue_tickets'] as $ticket)
                            <li>
                                <a href="{{ route('tickets.show', $ticket) }}" class="link block">
                                    №{{ $ticket->number }} · {{ $ticket->planned_at->format('H:i') }}
                                </a>
                                <p class="text-navy-500">{{ $ticket->client->name }} · {{ $ticket->specialist?->name ?? 'не назначен' }}</p>
                            </li>
                        @empty
                            <li class="text-navy-500">Просроченных заявок нет.</li>
                        @endforelse
                    </ul>
                    @if ($metrics['overdue'] > 0)
                        <a href="{{ route('tickets.index', ['overdue' => 1]) }}" class="link mt-4 inline-block text-sm">Все просроченные</a>
                    @endif
                </div>

                <div class="panel p-6">
                    <h3 class="font-display text-lg text-navy-800 mb-4">Ожидают акт</h3>
                    <ul class="space-y-3 text-sm">
                        @forelse ($queues['awaiting_act_tickets'] as $ticket)
                            <li>
                                <a href="{{ route('tickets.show', $ticket) }}" class="link block">
                                    №{{ $ticket->number }} · {{ $ticket->planned_at->format('H:i') }}
                                </a>
                                <p class="text-navy-500">{{ $ticket->client->name }} · {{ $ticket->specialist?->name ?? 'не назначен' }}</p>
                            </li>
                        @empty
                            <li class="text-navy-500">Заявок без акта нет.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="panel p-6">
                    <h3 class="font-display text-lg text-navy-800 mb-4">План на сегодня</h3>
                    <ul class="space-y-3 text-sm">
                        @forelse ($queues['today_tickets'] as $ticket)
                            <li>
                                <a href="{{ route('tickets.show', $ticket) }}" class="link block">
                                    {{ $ticket->planned_at->format('H:i') }} · №{{ $ticket->number }}
                                </a>
                                <p class="text-navy-500">{{ $ticket->client->name }} · {{ $ticket->status->label() }}</p>
                            </li>
                        @empty
                            <li class="text-navy-500">На сегодня заявок нет.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="panel p-6">
                <h3 class="font-display text-lg text-navy-800 mb-4">Специалисты</h3>
                <ul class="space-y-3">
                    @forelse ($specialists as $row)
                        <li class="flex items-center gap-3 text-sm">
                            <span class="inline-block h-2.5 w-2.5 rounded-full {{ $row['presence']->colorClass() }}"></span>
                            <span>{{ $row['user']->name }}</span>
                            <span class="text-navy-500">{{ $row['presence']->label() }}</span>
                        </li>
                    @empty
                        <li class="text-navy-500 text-sm">Нет активных специалистов.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-office-layout>
