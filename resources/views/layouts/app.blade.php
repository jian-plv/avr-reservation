<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Lab Reservations') }}</title>
        <link rel="icon" href="{{ asset('images/dtech-logo.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <script>
            try { document.documentElement.classList.toggle('dark', localStorage.getItem('avr-theme') === 'dark'); } catch {}
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900">
        <div class="min-h-screen bg-gray-100">
            <div class="print:hidden">
                @include('layouts.navigation')
            </div>

            @isset($header)
                <header class="bg-white border-b-4 border-gold print:hidden">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- Flash messages and workflow errors (field errors are shown next to their inputs). --}}
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 space-y-3 print:hidden">
                @if (session('success'))
                    <div role="status" class="rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
                @endif
                @if (session('warning'))
                    <div role="alert" class="rounded-md border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900">{{ session('warning') }}</div>
                @endif
                @php($banner = collect(['workflow', 'slot', 'facility', 'user'])->flatMap(fn ($k) => $errors->get($k)))
                @if ($banner->isNotEmpty())
                    <div role="alert" class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($banner as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
