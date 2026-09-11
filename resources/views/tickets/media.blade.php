@php
    $photosByKind = $ticket->photos->groupBy(fn ($photo) => $photo->kind->value);
@endphp

<div class="panel p-5 space-y-4">
    <h3 class="font-display text-lg text-navy-800">Фото</h3>
    <p class="text-sm text-navy-700" data-photo-pending="{{ $ticket->id }}"></p>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (\App\Enums\PhotoKind::cases() as $kind)
            <div class="space-y-2">
                <p class="text-sm font-medium text-navy-800">{{ $kind->label() }}</p>
                @foreach ($photosByKind->get($kind->value, collect()) as $photo)
                    <a href="{{ route('tickets.photos.show', [$ticket, $photo]) }}" class="link block text-sm">
                        Фото {{ $photo->created_at->format('d.m.Y H:i') }}
                    </a>
                @endforeach
                @can('recordWork', $ticket)
                    <form
                        method="POST"
                        action="{{ route('tickets.photos.store', $ticket) }}"
                        enctype="multipart/form-data"
                        class="space-y-2"
                        data-photo-form
                        data-ticket-id="{{ $ticket->id }}"
                        x-data="{ fileName: '' }"
                        x-on:reset="fileName = ''"
                    >
                        @csrf
                        <input type="hidden" name="kind" value="{{ $kind->value }}">
                        <x-photo-file-input :kind="$kind->value" />
                        <button class="link text-sm">Загрузить</button>
                    </form>
                @endcan
            </div>
        @endforeach
    </div>
</div>

<div class="panel p-5 space-y-3">
    <h3 class="font-display text-lg text-navy-800">Отчёт</h3>
    <p class="text-sm text-navy-600">Только для системы, в акт не попадает. Нужен, чтобы перевести заявку в «Ожидает акт» и закрыть её.</p>
    @can('recordWork', $ticket)
        <form method="POST" action="{{ route('tickets.report.update', $ticket) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <textarea
                name="comment"
                required
                rows="4"
                class="mt-1 block w-full rounded-xl border-navy-200"
                placeholder="Что сделано"
            >{{ old('comment', $ticket->report?->comment) }}</textarea>
            <button class="w-full sm:w-auto rounded-full bg-navy-700 text-white font-medium py-3 px-5 hover:bg-navy-800">Сохранить отчёт</button>
        </form>
    @else
        <p class="text-sm">{{ $ticket->report?->comment ?: 'Комментария пока нет.' }}</p>
    @endcan
</div>
