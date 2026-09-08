<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'FieldService') }}</title>

        <x-brand-fonts />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-navy-800 antialiased">
        <div class="app-canvas min-h-screen flex flex-col sm:justify-center items-center px-4 py-12">
            <div class="mb-10">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3">
                    <x-application-logo class="h-12 w-11 shrink-0" />
                    <span class="text-left">
                        <span class="block font-display text-3xl tracking-tight text-navy-800">FieldService</span>
                        <span class="mt-1 block text-sm text-navy-600">Сервис выездных работ</span>
                    </span>
                </a>
            </div>

            <div class="panel w-full sm:max-w-md px-8 py-9">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
