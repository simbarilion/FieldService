<x-office-layout>
    <x-slot name="header">
        <h2 class="page-title">{{ $employee->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="panel overflow-hidden p-6">
                <form method="POST" action="{{ route('users.update', $employee) }}" class="space-y-4" autocomplete="off">
                    @csrf
                    @method('PUT')
                    @include('office.users.form', ['employee' => $employee])
                    <x-primary-button>Сохранить</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-office-layout>
