<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'PraBookWo')</title>

    {{--
        Pengaman yang sama seperti welcome.blade.php bawaan Laravel.
        Tanpa ini, halaman error 500 (VineManifestNotFoundException) setiap
        kali `npm run dev` mati dan `npm run build` belum pernah dijalankan.
    --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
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
