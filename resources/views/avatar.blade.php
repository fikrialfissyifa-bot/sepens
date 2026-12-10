@extends('layout')
@use('App\Support\Avatar')
@section('title', 'Edit avatar')
@section('body')
@php
    $panel = $panel ?? false;
    $expression = Avatar::expression(old('avatar_expression_id', $member->avatar_expression_id));
    $color = Avatar::color(old('avatar_color_id', $member->avatar_color_id));
@endphp
<section class="card narrow stack">
    @if($panel)<a href="{{ route('admin', ['tab' => 'accounts']) }}">Kembali ke Kelola Akun</a>@endif
    <h1>{{ $panel ? 'Ubah avatar @'.$member->username : 'Edit avatar' }}</h1>
    <p>Pilih ekspresi, pilih warna kotak, lalu lihat hasilnya di pratinjau. Kalau sudah cocok, tekan Simpan avatar.</p>
    <div class="avatar-editor">
        <div class="stack avatar-sample">
            <h2>Pratinjau</h2>
            <x-avatar :expression="$expression->id" :color="$color->id" preview />
        </div>
        <form class="stack" method="post" action="{{ $panel ? route('admin.account.avatar.save', $member) : route('avatar.save') }}" data-avatar-editor>@csrf
            <x-avatar-choices :expression="$expression" :color="$color" />
            <div><button type="submit" class="primary">Simpan avatar</button></div>
        </form>
    </div>
</section>
@endsection
