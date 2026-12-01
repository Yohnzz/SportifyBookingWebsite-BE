<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SPORTIFY')</title>
    @vite(['resources/css/app.css'])
    @stack('head')
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen antialiased">
    <header class="bg-white border-b">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('jadwal') }}" class="text-xl font-bold tracking-tight">SPORTIFY</a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('jadwal') }}" class="hover:text-gray-600">Jadwal Mingguan</a>
            </nav>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-8">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
