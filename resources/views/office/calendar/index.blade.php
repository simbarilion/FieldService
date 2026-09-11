<x-office-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Календарь</h2>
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

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @include('calendar.toolbar')
            @include('calendar.board')
        </div>
    </div>
</x-office-layout>
