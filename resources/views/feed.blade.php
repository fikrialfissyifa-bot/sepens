@extends('layout')
@section('body')
@php($canWrite = auth()->check() && !auth()->user()->is_admin && auth()->user()->status === 'approved')
<section class="hero feedhero">
    <div><p class="eyebrow">KOMUNITAS MAHASISWA PENS</p><h1>Menfess kampus<span>.</span></h1><p>Curhat, tanya tugas, atau sapa seseorang di kampus.</p></div>
    <div class="heroart" aria-hidden="true">✳</div>
</section>
<div class="feedgrid">
    <aside class="sidebar">
        <section class="card stack" id="kirim">
            <h2>Tulis menfess</h2>
            @if($canWrite && !$settings['maintenance'])
                <form class="stack" action="{{ route('send') }}" method="post">@csrf
                    <label>Tujuan<input name="recipient" placeholder="Contoh: teman satu lab" value="{{ old('recipient') }}" maxlength="80" required></label>
                    <label>Kategori<select name="category">@foreach(\App\Models\Post::CATEGORIES as $item)<option @selected(old('category') === $item)>{{ $item }}</option>@endforeach</select></label>
                    <label>Pesan<textarea name="content" rows="5" minlength="10" maxlength="{{ $settings['max_length'] }}" data-counter required>{{ old('content') }}</textarea></label>
                    <small class="mono" data-remaining aria-live="polite">Sisa {{ $settings['max_length'] }} karakter</small>
                    <label class="trap" aria-hidden="true">Situs web<input name="website" tabindex="-1" autocomplete="off"></label>
                    <label class="check"><input type="checkbox" name="anonymous" value="1" @checked(old('anonymous'))> Tampil sebagai Anonim</label>
                    <label class="check"><input type="checkbox" name="sensitive" value="1" @checked(old('sensitive'))> Tandai sebagai konten sensitif</label>
                    <button class="primary">Kirim menfess →</button>
                </form>
            @elseif($canWrite)
                <p>Pengiriman menfess sedang dijeda.</p>
            @elseif(auth()->guest())
                <p>Daftar dan verifikasi KTM untuk mulai mengirim menfess.</p>
                <a class="btn primary" href="{{ route('register') }}">Daftar akun</a>
            @elseif(!auth()->user()->is_admin)
                <p>Fitur kirim tersedia setelah KTM disetujui.</p>
                <a href="{{ route('status') }}">Cek status verifikasi →</a>
            @else
                <a href="{{ route('admin') }}">Kelola menfess di panel admin →</a>
            @endif
        </section>
    </aside>
    <section class="timeline">
        <h2>Timeline</h2>
        <form class="search" action="{{ route('feed') }}" method="get">
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <input name="q" aria-label="Cari menfess" placeholder="Cari pesan atau tujuan…" value="{{ $q }}" maxlength="100"><button>Cari</button>
        </form>
        <div class="tabs chips" aria-label="Filter kategori">
            <a class="{{ !$category ? 'active' : '' }}" href="{{ route('feed', $q ? ['q'=>$q] : []) }}">Semua</a>
            @foreach(\App\Models\Post::CATEGORIES as $item)
                <a class="{{ $category === $item ? 'active' : '' }}" href="{{ route('feed', array_filter(['category'=>$item, 'q'=>$q])) }}">{{ $item }}</a>
            @endforeach
        </div>
        @forelse($posts as $post)
            @include('card')
        @empty
            <div class="card empty">{{ $q || $category ? 'Belum ada menfess yang cocok.' : 'Belum ada menfess yang tayang.' }}</div>
        @endforelse
        {{ $posts->links('pager') }}
    </section>
</div>
@if($canWrite && !$settings['maintenance'])<a class="btn primary floating" href="#kirim">+ Kirim menfess</a>@endif
@endsection