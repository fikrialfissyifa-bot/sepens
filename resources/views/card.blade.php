<article class="card post">
    <div class="row between">
        <h3>Untuk {{ $post->recipient }}</h3>
        <div class="row"><span class="badge">{{ $post->category }}</span><small class="mono">#MFS-{{ str_pad($post->id, 3, '0', STR_PAD_LEFT) }}</small></div>
    </div>
    @if($post->pinned)<small class="accent">Disematkan</small>@endif
    @if($post->sensitive || (mb_strlen($post->content) > 300 && !request()->routeIs('post')))
        <details><summary>{{ $post->sensitive ? 'Tampilkan konten sensitif' : 'Baca selengkapnya' }}</summary><p class="message">{{ $post->content }}</p></details>
    @else
        <p class="message">{{ $post->content }}</p>
    @endif
    <div class="postfoot row between">
        <small>{{ $post->anonymous ? 'Anonim' : '@'.$post->author->username }} · {{ $post->created_at->locale('id')->diffForHumans() }}</small>
        <div class="row actions">
            @if($canWrite)
                <button type="button" data-like-url="{{ route('like', $post) }}" aria-pressed="{{ in_array($post->id, $likedIds ?? [], true) ? 'true' : 'false' }}">♡ <span>{{ $post->likes_count }}</span></button>
            @else
                <span aria-label="Jumlah suka">♡ {{ $post->likes_count }}</span>
            @endif
            <a href="{{ route('post', $post) }}#komentar">Komentar</a>
            <button type="button" data-copy="{{ route('post', $post) }}">Salin link</button>
            @if($canWrite && !request()->routeIs('post'))<a href="{{ route('post', $post) }}#lapor">Lapor</a>@endif
        </div>
    </div>
</article>