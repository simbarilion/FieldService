<x-office-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Сегодня</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Новых заявок</p>
                    <p class="text-3xl font-semibold">{{ $metrics['new'] }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">В работе</p>
                    <p class="text-3xl font-semibold">{{ $metrics['in_work'] }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Завершено</p>
                    <p class="text-3xl font-semibold">{{ $metrics['closed'] }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Просрочено</p>
                    <p class="text-3xl font-semibold text-red-600">{{ $metrics['overdue'] }}</p>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium mb-4">Специалисты</h3>
                <ul class="space-y-3">
                    @forelse ($specialists as $row)
                        <li class="flex items-center gap-3 text-sm">
                            <span class="inline-block h-3 w-3 rounded-full {{ $row['presence']->colorClass() }}"></span>
                            <span>{{ $row['user']->name }}</span>
                            <span class="text-gray-500">{{ $row['presence']->label() }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500 text-sm">Нет активных специалистов.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-office-layout>
