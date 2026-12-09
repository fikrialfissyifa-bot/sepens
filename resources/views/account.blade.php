@extends('layout')
@section('title', match ($mode) { 'admin' => 'Masuk admin', 'login' => 'Masuk', default => 'Daftar' })
@section('body')
<div class="split">
    <section class="hero authhero">
        <span class="mark">✳</span>
        <h1>Sepens<span>.</span></h1>
        <p>Ruang menfess mahasiswa PENS. Pakai nama samaran untuk berbagi cerita dengan komunitas kampus.</p>
        <a href="{{ route('rules') }}">Baca aturan komunitas →</a>
    </section>
    <section class="card">
        <div class="tabs"><a class="{{ $mode === 'login' ? 'active' : '' }}" href="{{ route('login') }}">Masuk</a><a class="{{ $mode === 'register' ? 'active' : '' }}" href="{{ route('register') }}">Daftar akun</a></div>
        @if($mode !== 'register')
            <h2>{{ $mode === 'admin' ? 'Masuk sebagai admin' : 'Masuk ke Sepens' }}</h2>
            <form class="stack" method="post" action="{{ route($mode === 'admin' ? 'admin.login.submit' : 'login') }}">@csrf
                <label>Nama samaran atau email PENS<input name="identity" autocomplete="username" required></label>
                <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                <div class="row"><label class="check"><input type="checkbox" data-show-password> Lihat password</label><label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label></div>
                <button class="primary">Masuk</button>
            </form>
            @if($mode === 'login')<p><a href="{{ route('admin.login') }}">Masuk sebagai admin</a></p>@endif
            <details><summary>Lupa password?</summary><p>Hubungi pengelola Sepens untuk meminta reset akun. @if(config('sepens.contact')) Kontak admin: {{ config('sepens.contact') }}. @endif Siapkan nama samaran untuk verifikasi.</p></details>
        @else
            <h2>Daftar akun mahasiswa</h2>
            <form class="stack" method="post" action="{{ route('register') }}" enctype="multipart/form-data" data-alias-url="{{ route('alias') }}">@csrf
                <label>Nama asli sesuai KTM<input name="real_name" required maxlength="100"></label>
                <label>Nama samaran<input name="username" value="{{ old('username') }}" required pattern="[a-z0-9_]{3,24}" maxlength="24" autocomplete="username"></label>
                <small data-alias-message aria-live="polite">3–24 karakter. Gunakan huruf kecil, angka, atau garis bawah.</small>
                <div class="twocol"><label>Email PENS (opsional)<input type="email" name="email" maxlength="190"></label><label>NRP (opsional)<input name="nrp" inputmode="numeric" maxlength="30"></label></div>
                <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                <small data-strength aria-live="polite">Minimal 8 karakter.</small>
                <label>Konfirmasi password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
                <label class="check"><input type="checkbox" data-show-password> Lihat password</label>
                @include('upload')
                <label class="check"><input type="checkbox" name="rules" value="1" required><span>Saya menyetujui <a href="{{ route('rules') }}" target="_blank" rel="noopener">aturan komunitas</a> dan penggunaan KTM untuk verifikasi.</span></label>
                <button class="primary">Daftar dan kirim KTM</button>
            </form>
        @endif
    </section>
</div>
@endsection