<article class="card post">
    <div class="row between">
        <h3>Untuk {{ $post->recipient }}</h3>
        <div class="row"><span class="badge">{{ $post->category }}</span><small class="mono">#MFS-{{ str_pad($post->id, 3, '0', STR_PAD_LEFT) }}</small></div>
    </div>
    @if($post->pinned)<small class="accent">Disematkan</small>@endif
    @php($foldMessage = $post->sensitive || (mb_strlen($post->content) > 300 && !request()->routeIs('post')))
    @if($foldMessage)
        <details data-sensitive-attachment>
            <summary>{{ $post->sensitive ? 'Tampilkan konten sensitif' : 'Baca selengkapnya' }}</summary>
    @endif
    <x-message-bubble :category="$post->category" :text="$post->content"
        :attachment="$post->attachment?->id" :mime="$post->attachment?->mime"
        :removed="$post->attachment_removed" :sensitive="$post->sensitive" />
    @if($foldMessage)</details>@endif
    <div class="postfoot row between">
        <small>
            @if($post->anonymous)
                <span class="account-identity"><x-avatar anonymous /> Anonim</span>
            @else
                <x-identity :username="$post->author->username" :moderator="$post->author->is_admin"
                    :tag-name="$post->author->appreciationTag?->name" :tag-description="$post->author->appreciationTag?->description"
                    :tag-color="$post->author->appreciationTag?->color"
                    :avatar-expression="$post->author->avatar_expression_id" :avatar-color="$post->author->avatar_color_id" />
            @endif
            · {{ $post->created_at->locale('id')->diffForHumans() }}
        </small>
        <div class="row actions">
            @if($canWrite)
                <button type="button" class="reaction" data-like-url="{{ route('like', $post) }}" aria-label="Suka menfess {{ $post->id }}" aria-describedby="suka-{{ $post->id }}" aria-pressed="{{ in_array($post->id, $likedIds ?? [], true) ? 'true' : 'false' }}"><span class="heart" aria-hidden="true">♥</span><span id="suka-{{ $post->id }}"><span class="sr-only">Jumlah suka </span><span data-like-count>{{ $post->likes_count }}</span></span></button>
            @else
                <span aria-label="Jumlah suka">♡ {{ $post->likes_count }}</span>
            @endif
            <a href="{{ route('post', $post) }}#komentar">Komentar</a>
            <button type="button" data-copy="{{ route('post', $post) }}">Salin link</button>
            @if($canWrite && !request()->routeIs('post'))<a href="{{ route('post', $post) }}#lapor">Lapor</a>@endif
        </div>
    </div>
</article>
