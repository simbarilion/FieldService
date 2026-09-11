@php
    $isSelf = $employee && $employee->is(auth()->user());
@endphp

<div>
    <x-input-label for="name" value="Имя" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $employee?->name)" required />
    <x-input-error class="mt-2" :messages="$errors->get('name')" />
</div>

<div>
    <x-input-label for="email" value="Email" />
    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $employee?->email)" required />
    <x-input-error class="mt-2" :messages="$errors->get('email')" />
</div>

@if ($employee)
    <div class="hidden" aria-hidden="true">
        <input type="text" tabindex="-1" autocomplete="username">
        <input type="password" tabindex="-1" autocomplete="current-password">
    </div>
@endif

<div>
    <x-input-label for="password" :value="$employee ? 'Новый пароль' : 'Пароль'" />
    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full min-h-11" autocomplete="new-password" @required(! $employee) />
    <x-input-error class="mt-2" :messages="$errors->get('password')" />
</div>

<div>
    <x-input-label for="password_confirmation" :value="$employee ? 'Повторите новый пароль' : 'Подтверждение пароля'" />
    <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full min-h-11" autocomplete="new-password" />
    @if ($employee)
        <p class="mt-1 text-sm text-navy-500">Если пароль менять не нужно, не заполняйте эти поля.</p>
    @endif
</div>

<div>
    <x-input-label for="role" value="Роль" />
    <select id="role" name="role" class="mt-1 block w-full rounded-xl border-navy-200" required>
        @foreach ($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', $employee?->role?->value) === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('role')" />
</div>

<div>
    <x-input-label for="phone" value="Телефон" />
    <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $employee?->phone)" />
    <x-input-error class="mt-2" :messages="$errors->get('phone')" />
</div>

<div>
    <input type="hidden" name="is_active" value="0">
    <label class="inline-flex items-center gap-2">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            @checked(old('is_active', $employee?->is_active ?? true))
            @disabled($isSelf)
        >
        <span>Активен</span>
    </label>
    @if ($isSelf)
        <input type="hidden" name="is_active" value="1">
        <p class="mt-1 text-sm text-navy-500">Нельзя отключить свою учётную запись.</p>
    @endif
    <x-input-error class="mt-2" :messages="$errors->get('is_active')" />
</div>
