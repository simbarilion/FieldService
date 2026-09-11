<x-field-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">
                <a href="{{ route('field.today') }}" class="text-navy-800">Сегодня</a>
            </h2>
            <div class="flex items-center gap-3 text-sm">
                <a
                    href="{{ route($calendarRoute, ['view' => 'day', 'date' => $date->toDateString()]) }}"
                    class="{{ $view === 'day' ? 'text-navy-800 font-medium' : 'link' }}"
                >День</a>
                <a
                    href="{{ route($calendarRoute, ['view' => 'week', 'date' => $date->toDateString()]) }}"
                    class="{{ $view === 'week' ? 'text-navy-800 font-medium' : 'link' }}"
                >Неделя</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 space-y-4">
            @include('calendar.toolbar')
            @include('field.calendar.agenda')
        </div>
    </div>
</x-field-layout>
