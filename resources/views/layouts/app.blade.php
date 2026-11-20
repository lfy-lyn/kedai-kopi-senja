<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>

<body class="flex h-screen overflow-hidden bg-gray-50 font-sans antialiased">

    @include('layouts.partials.sidebar')

    <main class="flex-1 overflow-y-auto p-6 md:p-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>

</html>