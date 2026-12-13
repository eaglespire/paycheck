@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0b3b2e">

        {{-- Set the colour scheme before anything paints, so a dark page never flashes white. Kept in step with resources/js/theme.js. --}}
        <script>
            (() => {
                const theme = localStorage.getItem('theme');
                const dark = theme === 'dark' || (theme !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        <title>{{ $title }} · {{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body {{ $attributes->class(['h-full font-sans text-gray-950 antialiased dark:text-gray-100']) }}>
        {{ $slot }}

        @livewireScriptConfig
    </body>
</html>
