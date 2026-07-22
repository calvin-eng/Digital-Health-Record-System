<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', __('Dashboard')) - DHRS</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100">
    @include('partials.impersonation-banner')
    <div class="flex h-screen">
        <aside class="w-64 bg-[#1565C0] text-white flex flex-col fixed h-full z-30">
            <div class="flex items-center justify-between px-6 py-5 border-b border-blue-400">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/dhrs-logo.svg') }}" alt="DHRS" class="h-8 w-8">
                    <div>
                        <p class="font-bold text-white text-base">DHRS</p>
                        <p class="text-blue-200 text-xs">Afya ya Mama na Mtoto</p>
                    </div>
                </div>
                <form method="POST" 
                      action="{{ route('language.switch', session('locale','en') === 'en' ? 'sw' : 'en') }}">
                    @csrf
                    <button type="submit"
                        class="text-xs font-bold text-white border border-white 
                               rounded-full px-2 py-0.5 hover:bg-blue-700 transition">
                        {{ session('locale', 'en') === 'en' ? 'SW' : 'EN' }}
                    </button>
                </form>
            </div>

            <nav class="flex-1 px-4 py-6 space-y-1">
                {{ $sidebarLinks ?? '' }}
            </nav>

            <div class="px-4 py-4 border-t border-blue-400">
                <div class="flex items-center gap-3">
                    @if(auth()->user()->avatar)
                        <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="h-9 w-9 rounded-full object-cover">
                    @else
                        <div class="h-9 w-9 rounded-full bg-teal-500 flex items-center justify-center text-white font-bold text-sm">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                        <p class="text-blue-200 text-xs truncate">{{ ucfirst(auth()->user()->role) }}</p>
                    </div>
                </div>
                <a href="{{ route('profile.show') }}" class="block text-blue-200 hover:text-white text-xs mt-2 transition">Wasifu Wangu</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button class="text-blue-200 hover:text-white text-xs w-full text-left transition">&larr; Toka (Logout)</button>
                </form>
            </div>
        </aside>

        <div class="flex-1 ml-64 flex flex-col min-h-screen">
            <header class="bg-white shadow-sm sticky top-0 z-20">
                <div class="px-6 py-4 flex items-center justify-between">
                    <h1 class="text-gray-800 font-semibold text-lg">@yield('page-title', 'Dashboard')</h1>
                    <div class="flex items-center gap-4">
                        {{ $header ?? '' }}
                        <span class="text-gray-400 text-sm">{{ now()->format('d M Y') }}</span>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-6">
                @if(session('success'))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
                @endif
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
