@extends('layout')
@section('title', 'Selamat datang')
@section('body')
<section class="hero welcome-hero">
    <div class="zine-copy stack">
        <h1>Selamat, akunmu berhasil dibuat!</h1>
        <p>KTM-mu sudah disetujui. Sekarang kamu bisa membuat avatar dan mulai ikut ngobrol di Sepens.</p>
        <div class="row">
            <a class="btn primary" href="{{ route('avatar.edit') }}">Buat avatar</a>
            <form method="post" action="{{ route('welcome.skip') }}">@csrf
                <button type="submit">Lewati dulu</button>
            </form>
        </div>
    </div>
    <x-zine-collage />
</section>
@endsection
