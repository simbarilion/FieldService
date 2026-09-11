<div class="panel p-4 text-sm">
    <div class="flex items-center gap-2 md:flex-wrap md:gap-4">
        <a href="{{ route($calendarRoute, ['view' => $view, 'date' => $prevDate->toDateString()]) }}" class="link shrink-0">← Назад</a>
        <form method="GET" action="{{ route($calendarRoute) }}" class="min-w-0 flex-1 md:flex-none">
            <input type="hidden" name="view" value="{{ $view }}">
            <input
                type="date"
                name="date"
                value="{{ $date->toDateString() }}"
                class="w-full min-w-0 rounded-xl border-navy-200 text-sm md:w-auto"
                onchange="this.form.submit()"
            >
        </form>
        <a href="{{ route($calendarRoute, ['view' => $view, 'date' => $nextDate->toDateString()]) }}" class="link shrink-0">Вперёд →</a>
    </div>
</div>
