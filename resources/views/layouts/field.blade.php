<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'FieldService') }}</title>

        <x-pwa-head />
        <x-brand-fonts />

        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/field-status.js', 'resources/js/photo-queue.js'])
    </head>
    <body class="font-sans antialiased text-navy-800">
        <div class="app-canvas min-h-screen">
            <nav class="border-b border-navy-100/80 bg-white/70 backdrop-blur-sm">
                <div class="max-w-3xl mx-auto px-4">
                    <div class="flex justify-between items-center h-16">
                        <a href="{{ route('field.calendar') }}" class="font-display text-xl text-navy-800">Календарь</a>
                        <div class="flex items-center gap-4 text-sm">
                            <span class="text-navy-600">{{ Auth::user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="text-navy-500 hover:text-navy-800">Выйти</button>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>

            @isset($header)
                <header class="border-b border-navy-100/70 bg-white/45 backdrop-blur-sm">
                    <div class="max-w-3xl mx-auto py-4 px-4">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main>
                {{ $slot }}
            </main>
        </div>
        <script>
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js');
            }
        </script>
        <script src="/field-push.js" defer></script>
    </body>
</html>
