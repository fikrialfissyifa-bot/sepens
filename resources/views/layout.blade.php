<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Timeline') · Sepens</title>
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('sepens-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') } catch {}</script>
    <link rel="stylesheet" href="{{ asset('sepens.css') }}">
    <script defer src="{{ asset('sepens.js') }}"></script>
</head>
<body>
<header class="top"><nav class="wrap">
    <a class="brand" href="{{ route('feed') }}"><span class="mark">✳</span> sepens<span class="accent">.</span></a>
    <div class="navlinks">
        <a href="{{ route('rules') }}">Aturan</a>
        <button type="button" class="theme" data-theme-toggle aria-label="Ganti tema">◐</button>
        @if(request()->is('admin', 'admin/*'))
            @auth('admin')
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button>Keluar admin</button></form>
            @endauth
        @else
            @auth('web')
                @if(auth('web')->user()->status !== 'approved')
                    <a href="{{ route('status') }}">Verifikasi</a>
                @endif
                <form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a class="btn primary" href="{{ route('register') }}">Daftar</a>
            @endauth
            @auth('admin')<a href="{{ route('admin') }}">Admin</a>@endauth
        @endif
    </div>
</nav></header>
<main class="wrap main">
    @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
    @if($errors->any())
        <div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('body')
</main>
<footer class="wrap foot">Sepens · Menfess komunitas mahasiswa PENS</footer>
</body>
</html>