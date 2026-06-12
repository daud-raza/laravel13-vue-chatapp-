<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ChatApp') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    @vite(['resources/js/app.js'])
</head>
<body class="h-full bg-gray-50 antialiased">
    <div id="app" class="h-full"></div>
</body>
</html>
