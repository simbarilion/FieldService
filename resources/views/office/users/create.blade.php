<x-office-layout>
    <x-slot name="header">
        <h2 class="page-title">Новый сотрудник</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="panel overflow-hidden p-6">
                <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                    @csrf
                    @include('office.users.form', ['employee' => null])
                    <x-primary-button>Сохранить</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-office-layout>
