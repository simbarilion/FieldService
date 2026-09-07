<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Сотрудники</h2>
            <a href="{{ route('users.create') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Новый сотрудник</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if ($users->isEmpty())
                    <p class="text-sm text-gray-500">Сотрудников пока нет.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2">Имя</th>
                                <th class="py-2">Email</th>
                                <th class="py-2">Роль</th>
                                <th class="py-2">Телефон</th>
                                <th class="py-2">Статус</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $employee)
                                <tr class="border-b">
                                    <td class="py-2">{{ $employee->name }}</td>
                                    <td class="py-2">{{ $employee->email }}</td>
                                    <td class="py-2">{{ $employee->role->label() }}</td>
                                    <td class="py-2">{{ $employee->phone }}</td>
                                    <td class="py-2">{{ $employee->is_active ? 'Активен' : 'Отключён' }}</td>
                                    <td class="py-2 text-right">
                                        <a href="{{ route('users.edit', $employee) }}" class="text-indigo-600">Открыть</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-office-layout>
