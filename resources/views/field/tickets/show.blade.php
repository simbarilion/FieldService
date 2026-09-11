<x-field-layout>
    <x-slot name="header">
        <h2 class="page-title">Заявка №{{ $ticket->number }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 space-y-4">
            @if ($errors->any())
                <div class="bg-red-50 text-red-700 p-4 rounded-lg text-base">{{ $errors->first() }}</div>
            @endif

            <div class="panel p-5 space-y-2">
                <p class="text-lg">
                    <span class="text-navy-500">Статус:</span> {{ $ticket->status->label() }}
                    @if ($ticket->isOverdue())
                        <span class="text-red-600">Просрочена</span>
                    @endif
                </p>
                <p><span class="text-navy-500">Клиент:</span> {{ $ticket->client->name }}</p>
                <p><span class="text-navy-500">Адрес:</span> {{ $ticket->site->address }}</p>
                <p><span class="text-navy-500">Тип работ:</span> {{ $ticket->workType->name }}</p>
                <p><span class="text-navy-500">План:</span> {{ $ticket->planned_at->format('d.m.Y H:i') }}</p>
                <p>{{ $ticket->description }}</p>
            </div>

            <a
                href="{{ $ticket->site->yandexRouteUrl() }}"
                target="_blank"
                rel="noopener noreferrer"
                class="panel block w-full text-center p-4 text-lg font-medium text-navy-700"
            >Маршрут</a>

            @include('tickets.act-print')

            @if ($nextStatus)
                <form
                    method="POST"
                    action="{{ route('field.tickets.transition', $ticket) }}"
                    @if ($nextStatus === \App\Enums\TicketStatus::Arrived)
                        data-arrive-form
                    @else
                        data-status-form
                    @endif
                >
                    @csrf
                    <input type="hidden" name="status" value="{{ $nextStatus->value }}">
                    @if ($nextStatus === \App\Enums\TicketStatus::Arrived)
                        <input type="hidden" name="lat" value="">
                        <input type="hidden" name="lng" value="">
                    @endif
                    <button type="submit" class="w-full rounded-full bg-navy-600 text-white text-xl font-semibold py-4 px-4 hover:bg-navy-700">
                        {{ $nextStatus->label() }}
                    </button>
                </form>
            @endif

            @include('tickets.media')
            @include('tickets.close')

            <div class="panel p-5">
                <h3 class="font-display text-lg text-navy-800 mb-3">Журнал</h3>
                @forelse ($ticket->events as $event)
                    <p class="text-sm py-2 border-b">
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
</x-field-layout>
