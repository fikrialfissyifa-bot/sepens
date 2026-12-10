<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Timeline') · Sepens</title>
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('sepens-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') } catch {}</script>
    <link rel="stylesheet" href="{{ request()->getBasePath() }}/sepens.css">
    <script defer src="{{ request()->getBasePath() }}/sepens.js"></script>
</head>
<body>
<a class="skip-link btn primary" href="#utama">Lewati ke konten</a>
@php
    $inPanel = request()->is('admin', 'admin/*');
    $viewer = auth($inPanel ? 'admin' : 'web')->user();
@endphp
<header class="top"><nav class="wrap site-nav" aria-label="Navigasi utama">
    <a class="brand" href="{{ route('feed') }}" aria-label="Sepens, timeline"><span class="mark" aria-hidden="true">✳</span> sepens<span class="accent">.</span></a>
    @if($viewer)
        <x-identity :username="$viewer->username" :moderator="$viewer->is_admin"
            :tag-name="$viewer->appreciationTag?->name" :tag-description="$viewer->appreciationTag?->description"
            :tag-color="$viewer->appreciationTag?->color"
            :avatar-expression="$viewer->avatar_expression_id" :avatar-color="$viewer->avatar_color_id" />
    @endif
    <div class="nav-tools">
        <button type="button" class="theme icon-button" data-theme-toggle aria-label="Tema gelap" title="Ganti tema"><span aria-hidden="true">◐</span></button>
        <button type="button" class="menu-toggle" data-nav-toggle aria-expanded="false" aria-controls="nav-links" hidden>Menu</button>
    </div>
    <div class="navlinks" id="nav-links">
        <a href="{{ route('rules') }}">Aturan</a>
        @if($inPanel)
            @auth('admin')
                <a href="{{ route('admin') }}">Panel admin</a>
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Keluar admin</button></form>
            @endauth
        @else
            @auth('web')
                @if(!$viewer->canParticipate())
                    <a href="{{ route('status') }}">Verifikasi</a>
                @endif
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
            @else
                <a href="{{ route('register') }}">Daftar</a>
                <a class="btn primary" href="{{ route('login') }}">Masuk</a>
            @endauth
            @if(auth('admin')->check() || $viewer?->is_admin)<a href="{{ route('admin') }}">Panel admin</a>@endif
        @endif
    </div>
</nav></header>
<main class="wrap main" id="utama" tabindex="-1">
    @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
    @if($errors->any())
        <div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('body')
</main>
<footer class="wrap foot">Sepens · Menfess komunitas mahasiswa PENS</footer>
<div class="sr-only" role="status" id="action-status"></div>
@include('profile-dialog', ['profileEditor' => auth('web')->user()])
<dialog id="tag-dialog" class="card tag-dialog" aria-labelledby="tag-dialog-name" aria-describedby="tag-dialog-description">
    <div class="stack">
        <div class="row between">
            <h2><span class="identity-tag" id="tag-dialog-name"></span></h2>
            <button type="button" class="icon-button" data-dialog-close aria-label="Tutup penjelasan tag" autofocus><span aria-hidden="true">×</span></button>
        </div>
        <p class="message" id="tag-dialog-description"></p>
    </div>
</dialog>
</body>
</html>
