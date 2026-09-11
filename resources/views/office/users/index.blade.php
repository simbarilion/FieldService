<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="page-title">Сотрудники</h2>
            <a href="{{ route('users.create') }}" class="link text-sm">Новый сотрудник</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 min-w-0">
            <div class="panel employees-table-wrap p-2 md:p-6 min-w-0">
                @if ($users->isEmpty())
                    <p class="text-sm text-navy-500">Сотрудников пока нет.</p>
                @else
                    <table class="employees-table w-full text-left">
                        <thead>
                            <tr class="border-b">
                                <th>Имя</th>
                                <th>Email</th>
                                <th>Роль</th>
                                <th class="hidden md:table-cell">Телефон</th>
                                <th>Статус</th>
                                <th class="hidden md:table-cell"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $employee)
                                <tr class="border-b">
                                    <td>
                                        <a href="{{ route('users.edit', $employee) }}" class="link md:hidden">{{ $employee->name }}</a>
                                        <span class="hidden md:inline">{{ $employee->name }}</span>
                                    </td>
                                    <td>{{ $employee->email }}</td>
                                    <td>{{ $employee->role->label() }}</td>
                                    <td class="hidden md:table-cell">{{ $employee->phone }}</td>
                                    <td>{{ $employee->is_active ? 'Активен' : 'Отключён' }}</td>
                                    <td class="hidden md:table-cell text-right">
                                        <a href="{{ route('users.edit', $employee) }}" class="link">Открыть</a>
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
