<div class="panel p-4 text-sm">
    <div class="flex items-center gap-2 md:flex-wrap md:gap-4">
        <a href="{{ route($calendarRoute, ['view' => $view, 'date' => $prevDate->toDateString()]) }}" class="link shrink-0">← Назад</a>
        <form method="GET" action="{{ route($calendarRoute) }}" class="min-w-0 flex-1 md:flex-none flex items-center gap-2">
            <input type="hidden" name="view" value="{{ $view }}">
            <input
                type="date"
                name="date"
                value="{{ $date->toDateString() }}"
                class="w-full min-w-0 rounded-xl border-navy-200 text-sm md:w-auto"
                onchange="this.form.submit()"
            >
            <button type="submit" class="hidden md:inline link">Показать</button>
        </form>
        <a href="{{ route($calendarRoute, ['view' => $view, 'date' => $nextDate->toDateString()]) }}" class="link shrink-0">Вперёд →</a>
        <span class="hidden md:inline text-navy-500">
            @if ($view === 'week')
                {{ $from->format('d.m.Y') }} — {{ $to->format('d.m.Y') }}
            @else
                {{ $date->format('d.m.Y') }}
            @endif
        </span>
    </div>
</div>
