@php
    $isSelf = $employee && $employee->is(auth()->user());
    $passwordName = $employee ? 'new_password' : 'password';
    $passwordConfirmationName = $employee ? 'new_password_confirmation' : 'password_confirmation';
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

<div>
    <x-input-label for="{{ $passwordName }}" :value="$employee ? 'Новый пароль' : 'Пароль'" />
    <div class="password-box mt-1" style="display:block;width:100%;min-height:44px;border:1px solid #C9D7E6;border-radius:12px;background:#fff;padding:0 12px;box-sizing:border-box;">
        <input
            id="{{ $passwordName }}"
            name="{{ $passwordName }}"
            type="text"
            inputmode="text"
            autocomplete="off"
            autocorrect="off"
            spellcheck="false"
            class="password-box-input"
            style="display:block;width:100%;min-height:44px;margin:0;padding:0;border:0;background:transparent;box-shadow:none;-webkit-text-security:disc;"
            @required(! $employee)
        >
    </div>
    <x-input-error class="mt-2" :messages="$errors->get($passwordName)" />
</div>

<div>
    <x-input-label for="{{ $passwordConfirmationName }}" :value="$employee ? 'Повторите новый пароль' : 'Подтверждение пароля'" />
    <div class="password-box mt-1" style="display:block;width:100%;min-height:44px;border:1px solid #C9D7E6;border-radius:12px;background:#fff;padding:0 12px;box-sizing:border-box;">
        <input
            id="{{ $passwordConfirmationName }}"
            name="{{ $passwordConfirmationName }}"
            type="text"
            inputmode="text"
            autocomplete="off"
            autocorrect="off"
            spellcheck="false"
            class="password-box-input"
            style="display:block;width:100%;min-height:44px;margin:0;padding:0;border:0;background:transparent;box-shadow:none;-webkit-text-security:disc;"
        >
    </div>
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
