<x-office-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="page-title">Сотрудники</h2>
            <a href="{{ route('users.create') }}" class="link text-sm">Новый сотрудник</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 min-w-0">
            <div class="panel tickets-table-wrap employees-table-wrap p-2 md:p-6 min-w-0">
                @if ($users->isEmpty())
                    <p class="text-sm text-navy-500">Сотрудников пока нет.</p>
                @else
                    <table class="tickets-table employees-table w-full text-left">
                        <thead>
                            <tr class="border-b">
                                <th>Имя</th>
                                <th>Роль</th>
                                <th>Телефон</th>
                                <th>Статус</th>
                                <th class="hidden md:table-cell">Email</th>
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
                                    <td>{{ $employee->role->label() }}</td>
                                    <td>{{ $employee->phone }}</td>
                                    <td>
                                        <span class="md:hidden">{{ $employee->is_active ? 'Актив' : 'Откл.' }}</span>
                                        <span class="hidden md:inline">{{ $employee->is_active ? 'Активен' : 'Отключён' }}</span>
                                    </td>
                                    <td class="hidden md:table-cell">{{ $employee->email }}</td>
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
