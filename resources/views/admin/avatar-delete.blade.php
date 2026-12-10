@extends('layout')
@section('title', 'Konfirmasi penghapusan avatar')
@section('body')
<section class="card narrow stack">
    <a href="{{ route('admin', ['tab' => 'avatars']) }}">Kembali ke Kelola Avatar</a>
    <h1>Hapus {{ $option->name }}?</h1>
    <p>{{ $used }} akun member memakai pilihan ini.</p>
    @if($option->is_default)<p>Pengganti akan menjadi pilihan bawaan.</p>@endif
    @if($alternatives->isEmpty())
        <p>Pilihan terakhir untuk jenis ini tidak bisa dihapus.</p>
    @else
        <form class="stack" action="{{ route('admin.avatar.delete', [$kind, $option->id]) }}" method="post">@csrf
            @if($used || $option->is_default)
                <label>Pengganti
                    <select name="replacement_id" required>
                        <option value="">Pilih pengganti</option>
                        @foreach($alternatives as $choice)
                            <option value="{{ $choice->id }}" @selected(old('replacement_id') == $choice->id)>{{ $choice->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <div><button type="submit" class="danger">Hapus {{ $option->name }}</button></div>
        </form>
    @endif
</section>
@endsection
