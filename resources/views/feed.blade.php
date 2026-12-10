@extends('layout')
@section('body')
@php($canWrite = auth('web')->user()?->canParticipate())
<div class="feedhero">
    <img src="{{ asset('images/sepens-hero.webp') }}" width="1959" height="803"
        alt="Sepens — komunitas menfess mahasiswa PENS">
</div>
<div class="feedgrid">
    <aside class="sidebar">
        <section class="card stack" id="kirim">
            <h2>Tulis menfess</h2>
            @if($canWrite && !$settings['maintenance'])
                <form class="stack" action="{{ route('send') }}" method="post" enctype="multipart/form-data">@csrf
                    <label>Tujuan<input name="recipient" placeholder="Contoh: teman satu lab" value="{{ old('recipient') }}" maxlength="80" required></label>
                    <label>Kategori<select name="category">@foreach(\App\Models\Post::CATEGORIES as $item)<option @selected(old('category') === $item)>{{ $item }}</option>@endforeach</select></label>
                    <label>Pesan<textarea name="content" rows="5" minlength="10" maxlength="{{ $settings['max_length'] }}" data-counter>{{ old('content') }}</textarea></label>
                    <x-attachment-picker />
                    <small class="mono" data-remaining aria-live="polite">Sisa {{ $settings['max_length'] }} karakter</small>
                    <label class="trap" aria-hidden="true">Situs web<input name="website" tabindex="-1" autocomplete="off"></label>
                    @unless(auth('web')->user()->is_admin)
                        <label class="check"><input type="checkbox" name="anonymous" value="1" @checked(old('anonymous'))> Tampil sebagai Anonim</label>
                    @endunless
                    <label class="check"><input type="checkbox" name="sensitive" value="1" @checked(old('sensitive'))> Tandai sebagai konten sensitif</label>
                    <button type="submit" class="primary">Kirim menfess →</button>
                </form>
            @elseif($canWrite)
                <p>Pengiriman menfess sedang dijeda.</p>
            @elseif(auth()->guest())
                <p>Daftar dan verifikasi KTM untuk mulai mengirim menfess.</p>
                <a class="btn primary" href="{{ route('register') }}">Daftar akun</a>
            @else
                <p>Fitur kirim tersedia setelah KTM disetujui.</p>
                <a href="{{ route('status') }}">Cek status verifikasi →</a>
            @endif
        </section>
    </aside>
    <section class="timeline">
        <div class="row between section-heading">
            <h2>Timeline</h2>
            @if($canWrite && !$settings['maintenance'])<a class="btn compose-shortcut" href="#kirim">Tulis menfess</a>@endif
        </div>
        <form class="search" action="{{ route('feed') }}" method="get">
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <input name="q" aria-label="Cari menfess" placeholder="Cari pesan atau tujuan…" value="{{ $q }}" maxlength="100"><button type="submit">Cari</button>
        </form>
        <nav class="tabs chips" aria-label="Filter kategori">
            <a @if(!$category) aria-current="true" @endif href="{{ route('feed', $q !== '' ? ['q'=>$q] : []) }}">Semua</a>
            @foreach(\App\Models\Post::CATEGORIES as $item)
                <a @if($category === $item) aria-current="true" @endif href="{{ route('feed', ['category'=>$item] + ($q !== '' ? ['q'=>$q] : [])) }}">{{ $item }}</a>
            @endforeach
        </nav>
        @forelse($posts as $post)
            @include('card')
        @empty
            <div class="card empty">{{ $q || $category ? 'Belum ada menfess yang cocok.' : 'Belum ada menfess yang tayang.' }}</div>
        @endforelse
        {{ $posts->links('pager') }}
    </section>
</div>
@endsection
