<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DHRS') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        @include('partials.impersonation-banner')
        <div class="min-h-screen bg-bg">
            @include('layouts.navigation')

            <!-- Language Switch -->
            <div class="absolute top-4 right-4 z-50">
                <form method="POST" 
                      action="{{ route('language.switch', session('locale','en') === 'en' ? 'sw' : 'en') }}">
                    @csrf
                    <button type="submit"
                        class="text-xs font-bold text-white bg-primary border border-white 
                               rounded-full px-2 py-0.5 hover:bg-primary-dark transition">
                        {{ session('locale', 'en') === 'en' ? 'SW' : 'EN' }}
                    </button>
                </form>
            </div>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-surface border-b border-border">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
