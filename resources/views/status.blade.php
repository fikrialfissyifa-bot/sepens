@extends('layout')
@section('title', 'Verifikasi KTM')
@section('body')
<section class="card narrow">
    <h1>Verifikasi KTM</h1>
    @switch(auth()->user()->status)
        @case('pending')
            <h2>Menunggu persetujuan admin</h2>
            <p>KTM kamu sudah dikirim dan sedang menunggu pemeriksaan. Fitur kirim menfess akan aktif setelah admin menyetujui akunmu.</p>
            <p><a class="btn primary" href="{{ route('status') }}">Cek status terbaru</a></p>
            @break
        @case('approved')
            <h2>Akun sudah aktif</h2>
            <p>Kamu sudah bisa mengirim menfess.</p>
            <p><a class="btn primary" href="{{ route('feed') }}#kirim">Tulis menfess</a></p>
            @break
        @case('suspended')<p>Akun kamu sedang ditangguhkan.</p>@break
        @case('rejected')
            <p>KTM perlu diunggah ulang.</p><blockquote>{{ auth()->user()->reason }}</blockquote>
            <form class="stack" method="post" action="{{ route('status') }}" enctype="multipart/form-data">@csrf
                @include('upload')
                <button type="submit" class="primary">Kirim ulang KTM</button>
            </form>
            @break
    @endswitch
    <p><a href="{{ route('feed') }}">Kembali ke timeline →</a></p>
</section>
@endsection