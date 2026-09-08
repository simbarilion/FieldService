@props(['kind'])

@php
    $id = 'photo-'.$kind;
@endphp

<div class="space-y-2">
    <label for="{{ $id }}" class="flex min-h-[2.75rem] min-w-0 cursor-pointer items-center gap-2 rounded-full border border-dashed border-navy-200 bg-paper/80 px-3 py-2 text-sm text-navy-700 transition hover:border-navy-400 hover:bg-white">
        <svg class="h-4 w-4 shrink-0 text-navy-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8.25A2.25 2.25 0 015.25 6h2.086a1.5 1.5 0 001.06-.44l.828-.828A1.5 1.5 0 0110.286 4.5h3.428a1.5 1.5 0 011.06.44l.829.828a1.5 1.5 0 001.06.44h2.086A2.25 2.25 0 0121 8.25v9A2.25 2.25 0 0118.75 19.5H5.25A2.25 2.25 0 013 17.25v-9z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15.75a3 3 0 100-6 3 3 0 000 6z" />
        </svg>
        <span class="min-w-0 truncate" x-text="fileName || 'Не выбран'">Не выбран</span>
    </label>
    <input
        id="{{ $id }}"
        type="file"
        name="photo"
        accept="image/jpeg,image/png,image/webp"
        capture="environment"
        required
        class="sr-only"
        x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''"
    >
</div>
