<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', __('Dashboard')) - DHRS</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-bg">
    @include('partials.impersonation-banner')
    <div class="flex h-screen">
        <aside class="w-64 bg-surface text-text-primary flex flex-col fixed h-full z-30 border-r border-border">
            <div class="flex items-center justify-between px-6 py-5 border-b border-border">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="DHRS" class="h-8 w-8">
                    <div>
                        <p class="font-bold text-text-primary text-base">DHRS</p>
                        <p class="text-text-secondary text-xs">{{ __('Maternal & Child Health') }}</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 px-4 py-6 space-y-1">
                {{ $sidebarLinks ?? '' }}
            </nav>

            <div class="px-4 py-4 border-t border-border">
                <div class="flex items-center gap-3">
                    @if(auth()->user()->avatar)
                        <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="h-9 w-9 rounded-full object-cover">
                    @else
                        <div class="h-9 w-9 rounded-full bg-secondary flex items-center justify-center text-white font-bold text-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="text-text-primary text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                        <p class="text-text-secondary text-xs truncate">{{ ucfirst(auth()->user()->role) }}</p>
                    </div>
                </div>
                <a href="{{ route('profile.show') }}" class="block text-text-secondary hover:text-text-primary text-xs mt-2 transition">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button class="text-text-secondary hover:text-text-primary text-xs w-full text-left transition">&larr; {{ __('Logout') }}</button>
                </form>
            </div>
        </aside>

        <div class="flex-1 ml-64 flex flex-col min-h-screen">
            <header class="bg-surface border-b border-border sticky top-0 z-20">
                <div class="px-6 py-4 flex items-center justify-between">
                    <h1 class="text-text-primary font-semibold text-lg">@yield('page-title', __('Dashboard'))</h1>
                    <div class="flex items-center gap-4">
                        {{ $header ?? '' }}
                        <form method="POST"
                              action="{{ route('language.switch', session('locale', 'en') === 'en' ? 'sw' : 'en') }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center rounded-full border border-primary bg-surface px-3 py-1 text-xs font-bold text-primary hover:bg-primary-tint transition"
                                title="{{ __('Switch language') }}">
                                {{ session('locale', 'en') === 'en' ? 'SW' : 'EN' }}
                            </button>
                        </form>
                        <span class="text-text-muted text-sm">{{ now()->format('d M Y') }}</span>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-6">
                @if(session('success'))
                    <div class="mb-4 bg-success-bg border border-success text-success px-4 py-3 rounded">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="mb-4 bg-danger-bg border border-danger text-danger px-4 py-3 rounded">{{ session('error') }}</div>
                @endif
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
