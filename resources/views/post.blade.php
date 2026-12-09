@extends('layout')
@section('title', 'Menfess #'.$post->id)
@section('body')
@php($canWrite = auth()->check() && !auth()->user()->is_admin && auth()->user()->status === 'approved')
<section class="narrow stack">
    <a href="{{ route('feed') }}">← Timeline</a>
    @include('card')
    <div class="card stack" id="komentar">
        <h2>Komentar</h2>
        @if($canWrite)
            <form class="stack" method="post" action="{{ route('comment', $post) }}">@csrf
                <label>Balasan<textarea name="content" required minlength="2" maxlength="500" rows="3"></textarea></label>
                <button class="primary">Kirim komentar</button>
            </form>
        @endif
        @forelse($comments as $comment)
            <div class="comment"><strong>{{ $comment->user_id == $post->user_id ? 'OP' : '@'.$comment->username }}</strong><p class="message">{{ $comment->content }}</p></div>
        @empty<p>Belum ada komentar.</p>@endforelse
        {{ $comments->links('pager') }}
    </div>
    @if($canWrite)
        <details class="card" id="lapor"><summary>Laporkan menfess</summary>
            <form class="stack" method="post" action="{{ route('report', $post) }}">@csrf
                <label>Alasan laporan<select name="reason">@foreach(\App\Http\Controllers\FeedController::REPORTS as $reason)<option>{{ $reason }}</option>@endforeach</select></label>
                <button>Kirim laporan</button>
            </form>
        </details>
    @endif
</section>
@endsection