<x-office-layout>
    <x-slot name="header">
        <h2 class="page-title">Заявка №{{ $ticket->number }}</h2>
    </x-slot>

    <div class="py-12 space-y-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('warning'))
                <div class="bg-amber-50 text-amber-800 p-3 rounded">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 text-red-700 p-3 rounded">{{ $errors->first() }}</div>
            @endif

            <div class="panel p-6 space-y-2 text-sm">
                <p><span class="text-navy-500">Статус:</span> {{ $ticket->status->label() }}
                    @if ($ticket->isOverdue())
                        <span class="text-red-600">Просрочена</span>
                    @endif
                </p>
                <p><span class="text-navy-500">Клиент:</span> {{ $ticket->client->name }}</p>
                <p><span class="text-navy-500">Адрес:</span> {{ $ticket->site->address }}</p>
                <p><span class="text-navy-500">Тип работ:</span> {{ $ticket->workType->name }}</p>
                <p><span class="text-navy-500">Специалист:</span> {{ $ticket->specialist?->name ?? 'не назначен' }}</p>
                <p><span class="text-navy-500">План:</span> {{ $ticket->planned_at->format('d.m.Y H:i') }}</p>
                <p>{{ $ticket->description }}</p>
            </div>

            @can('update', $ticket)
                <div class="panel p-6">
                    <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <x-input-label for="planned_at" value="План" />
                            <x-text-input id="planned_at" name="planned_at" type="datetime-local" class="mt-1 block w-full" value="{{ old('planned_at', $ticket->planned_at->format('Y-m-d\TH:i')) }}" />
                        </div>
                        <div>
                            <x-input-label for="description" value="Описание" />
                            <textarea id="description" name="description" class="mt-1 block w-full rounded-xl border-navy-200">{{ old('description', $ticket->description) }}</textarea>
                        </div>
                        <x-primary-button>Сохранить</x-primary-button>
                    </form>
                </div>
            @endcan

            @can('assign', $ticket)
                <div class="panel p-6">
                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="space-y-3">
                        @csrf
                        <x-input-label for="specialist_id" value="Назначить специалиста" />
                        <select id="specialist_id" name="specialist_id" class="block w-full rounded-xl border-navy-200" required>
                            @foreach ($specialists as $specialist)
                                <option value="{{ $specialist->id }}" @selected($ticket->specialist_id === $specialist->id)>{{ $specialist->name }}</option>
                            @endforeach
                        </select>
                        <x-primary-button>Назначить</x-primary-button>
                    </form>
                </div>
            @endcan

            @include('tickets.act-print')

            @can('transition', $ticket)
                @if (count($forwardStatuses))
                    <div class="panel p-6 space-y-2">
                        <p class="text-sm font-medium">Статус вручную</p>
                        @foreach ($forwardStatuses as $status)
                            @if ($status !== \App\Enums\TicketStatus::Cancelled)
                                <form method="POST" action="{{ route('tickets.transition', $ticket) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $status->value }}">
                                    <button class="link text-sm">{{ $status->label() }}</button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                @endif
            @endcan

            @can('cancel', $ticket)
                @if (! $ticket->status->isTerminal())
                    <form method="POST" action="{{ route('tickets.cancel', $ticket) }}">
                        @csrf
                        <button class="text-red-600 text-sm">Отменить заявку</button>
                    </form>
                @endif
            @endcan

            @include('tickets.media')
            @include('tickets.close')

            <div class="panel p-6">
                <h3 class="font-display text-lg text-navy-800 mb-3">Журнал</h3>
                @forelse ($ticket->events as $event)
                    <p class="text-sm py-1 border-b">
                        {{ $event->created_at->format('d.m.Y H:i') }}
                        — {{ $event->user->name }}:
                        {{ $event->from_status->label() }} → {{ $event->to_status->label() }}
                        @if ($event->note)
                            ({{ $event->note }})
                        @endif
                        @if ($event->to_status === \App\Enums\TicketStatus::Arrived && $event->lat === null)
                            <span class="text-navy-500">без координат</span>
                        @endif
                    </p>
                @empty
                    <p class="text-sm text-navy-500">Событий пока нет.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-office-layout>
