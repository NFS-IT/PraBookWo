<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'PraBookWo')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-neutral-100 text-neutral-900 antialiased">
    @if (session('sukses'))
        <div class="bg-green-600 px-4 py-3 text-center text-sm text-white">
            {{ session('sukses') }}
        </div>
    @endif

    @yield('konten')
</body>
</html>
