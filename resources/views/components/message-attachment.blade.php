@props(['id' => null, 'mime' => null, 'removed' => false, 'empty' => false, 'admin' => false, 'sensitive' => false])

@if($id)
    @php($url = route($admin ? 'admin.attachment.show' : 'attachment.show', $id))
    <div class="message-attachment stack">
        @if(str_starts_with($mime, 'image/'))
            <img @if($sensitive) data-attachment-src="{{ $url }}" @else src="{{ $url }}" @endif
                loading="lazy" alt="Gambar lampiran">
            @if($sensitive)<noscript><a href="{{ $url }}">Buka gambar lampiran</a></noscript>@endif
        @elseif(str_starts_with($mime, 'video/'))
            <video @if($sensitive) data-attachment-src="{{ $url }}" @else src="{{ $url }}" @endif
                controls preload="none" playsinline aria-label="Video lampiran"></video>
            @if($sensitive)<noscript><a href="{{ $url }}">Buka video lampiran</a></noscript>@endif
        @else
            <div><a class="btn" href="{{ $url }}">Unduh dokumen</a></div>
        @endif
        @if($admin)
            <form action="{{ route('admin.attachment.remove', $id) }}" method="post">@csrf
                <button type="submit" class="danger" data-confirm="Hapus lampiran ini? Isi teks kiriman akan tetap ada.">Hapus lampiran</button>
            </form>
        @endif
    </div>
@elseif($removed && $empty)
    <p>Lampiran dihapus oleh moderator</p>
@endif
