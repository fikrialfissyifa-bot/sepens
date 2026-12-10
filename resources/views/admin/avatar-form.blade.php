@extends('layout')
@section('title', 'Kelola Avatar')
@section('body')
@php
    $face = $kind === 'expression';
    $title = ($option ? 'Edit ' : 'Tambah ').($face ? 'ekspresi' : 'warna');
    $name = old('name', $option?->name);
    $hex = old('hex', $option?->hex ?? '#FF4C19');
    $hex = is_string($hex) ? $hex : '';
    $validHex = preg_match('/^#[a-f0-9]{6}$/iD', $hex) ? $hex : '#FF4C19';
@endphp
<section class="card narrow stack">
    <a href="{{ route('admin', ['tab' => 'avatars']) }}">Kembali ke Kelola Avatar</a>
    <h1>{{ $title }}</h1>
    <div class="avatar-editor">
        <div class="stack avatar-sample">
            <h2>Pratinjau</h2>
            <x-avatar :expression="$face ? $option?->id : null" :color="$face ? null : $option?->id" preview />
        </div>
        <form class="stack" method="post" action="{{ route('admin.avatar.save', ['kind' => $kind, 'id' => $option?->id]) }}"
            @if($face) enctype="multipart/form-data" @endif data-avatar-catalog-form>@csrf
            <label>Nama <input name="name" value="{{ is_string($name) ? $name : '' }}" maxlength="60" required></label>
            @if($face)
                <label>Gambar wajah transparan
                    <input type="file" name="image" accept="image/png,image/webp" @required(!$option)>
                </label>
                <small>PNG atau WebP, maksimal 1 MB.</small>
            @else
                <label>Pemilih warna <input type="color" data-avatar-picker value="{{ $validHex }}"></label>
                <label>Kode HEX <input name="hex" value="{{ $hex }}" pattern="#[0-9A-Fa-f]{6}" maxlength="7" required></label>
            @endif
            <div><button type="submit" class="primary">Simpan</button></div>
        </form>
    </div>
</section>
@endsection
