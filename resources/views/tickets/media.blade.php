@php
    $photosByKind = $ticket->photos->groupBy(fn ($photo) => $photo->kind->value);
@endphp

<div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
    <h3 class="font-medium">Фото</h3>
    <p class="text-sm text-amber-700" data-photo-pending="{{ $ticket->id }}"></p>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (\App\Enums\PhotoKind::cases() as $kind)
            <div class="space-y-2">
                <p class="text-sm font-medium">{{ $kind->label() }}</p>
                @foreach ($photosByKind->get($kind->value, collect()) as $photo)
                    <a href="{{ route('tickets.photos.show', [$ticket, $photo]) }}" class="block text-sm text-indigo-600">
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
                    >
                        @csrf
                        <input type="hidden" name="kind" value="{{ $kind->value }}">
                        <input
                            type="file"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                            capture="environment"
                            required
                            class="block w-full text-sm"
                        >
                        <button class="text-indigo-600 text-sm">Загрузить</button>
                    </form>
                @endcan
            </div>
        @endforeach
    </div>
</div>

<div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-3">
    <h3 class="font-medium">Отчёт</h3>
    @can('recordWork', $ticket)
        <form method="POST" action="{{ route('tickets.report.update', $ticket) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <textarea
                name="comment"
                required
                rows="4"
                class="block w-full rounded-md border-gray-300"
                placeholder="Что сделано"
            >{{ old('comment', $ticket->report?->comment) }}</textarea>
            <button class="w-full sm:w-auto rounded-lg bg-indigo-600 text-white font-medium py-3 px-4">Сохранить отчёт</button>
        </form>
    @else
        <p class="text-sm">{{ $ticket->report?->comment ?: 'Комментария пока нет.' }}</p>
    @endcan
</div>

<div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-3">
    <h3 class="font-medium">Материалы</h3>
    <ul class="space-y-2 text-sm">
        @forelse ($ticket->materials as $material)
            <li class="flex items-center justify-between gap-3 border-b py-2">
                <span>{{ $material->name }} — {{ $material->quantity }} {{ $material->unit->label() }}</span>
                @can('recordWork', $ticket)
                    <form method="POST" action="{{ route('tickets.materials.destroy', [$ticket, $material]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600">Удалить</button>
                    </form>
                @endcan
            </li>
        @empty
            <li class="text-gray-500">Материалов нет.</li>
        @endforelse
    </ul>
    @can('recordWork', $ticket)
        <form method="POST" action="{{ route('tickets.materials.store', $ticket) }}" class="grid gap-3 sm:grid-cols-4 items-end">
            @csrf
            <div class="sm:col-span-2">
                <x-input-label for="material_name" value="Название" />
                <x-text-input id="material_name" name="name" class="mt-1 block w-full" required />
            </div>
            <div>
                <x-input-label for="material_quantity" value="Кол-во" />
                <x-text-input id="material_quantity" name="quantity" type="number" step="0.01" class="mt-1 block w-full" required />
            </div>
            <div>
                <x-input-label for="material_unit" value="Ед." />
                <select id="material_unit" name="unit" class="mt-1 block w-full rounded-md border-gray-300" required>
                    @foreach (\App\Enums\MaterialUnit::cases() as $unit)
                        <option value="{{ $unit->value }}">{{ $unit->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="sm:col-span-4 text-left text-indigo-600">Добавить материал</button>
        </form>
    @endcan
</div>
