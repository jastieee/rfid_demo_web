<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RFID Monitor')</title>

    <script>
        window.WS_PORT = {{ env('WS_PORT', 8888) }};
        window.WS_HOST = '{{ request()->getHost() }}';
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-gray-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="/" class="flex items-center">
                        <span class="text-white text-2xl font-bold">📡 RFID Monitor</span>
                    </a>
                </div>
                <div class="flex items-center">
                    <div class="flex items-center text-white">
                        <span class="inline-block w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse-slow"></span>
                        <span class="text-sm font-medium" id="statusText">Connected</span>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div id="app">
        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>