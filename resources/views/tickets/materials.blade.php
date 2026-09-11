<div class="space-y-3">
    <h4 class="font-medium text-navy-800">Материалы</h4>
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
            <li class="text-navy-500">Материалов нет.</li>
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
                <select id="material_unit" name="unit" class="mt-1 block w-full rounded-xl border-navy-200" required>
                    @foreach (\App\Enums\MaterialUnit::cases() as $unit)
                        <option value="{{ $unit->value }}">{{ $unit->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="sm:col-span-4 text-left link">Добавить материал</button>
        </form>
    @endcan
</div>
