@extends('layout')
@section('title', 'Menfess #'.$post->id)
@section('body')
@php($canWrite = auth('web')->user()?->canParticipate())
<section class="narrow stack">
    <a href="{{ route('feed') }}">← Timeline</a>
    @include('card')
    <div class="card stack" id="komentar">
        <h2 class="section-heading">Komentar</h2>
        @if($canWrite)
            <form class="stack" method="post" action="{{ route('comment', $post) }}" enctype="multipart/form-data">@csrf
                <label>Balasan<textarea name="content" minlength="2" maxlength="500" rows="3">{{ old('content') }}</textarea></label>
                <x-attachment-picker />
                <button type="submit" class="primary">Kirim komentar</button>
            </form>
        @endif
        @forelse($comments as $comment)
            @php($isSender = (int) $comment->user_id === (int) $post->user_id)
            <div class="comment">
                <strong class="row">
                    @if($isSender && $post->anonymous)
                        <span>Anonim</span>
                        <span class="sender-badge">Sender</span>
                    @else
                        <x-identity :username="$comment->username" :moderator="$comment->is_admin" :sender="$isSender"
                            :tag-name="$comment->tag_name" :tag-description="$comment->tag_description"
                            :tag-color="$comment->tag_color"
                            :avatar-expression="$comment->avatar_expression_id" :avatar-color="$comment->avatar_color_id" />
                    @endif
                </strong>
                <x-message-bubble :category="$post->category" :text="$comment->content"
                    :attachment="$comment->attachment_id" :mime="$comment->attachment_mime"
                    :removed="$comment->attachment_removed" :fold-attachment="$post->sensitive" />
            </div>
        @empty<p>Belum ada komentar.</p>@endforelse
        {{ $comments->links('pager') }}
    </div>
    @if($canWrite)
        <details class="card" id="lapor"><summary>Laporkan menfess</summary>
            <form class="stack" method="post" action="{{ route('report', $post) }}">@csrf
                <label>Alasan laporan<select name="reason">@foreach(\App\Http\Controllers\FeedController::REPORTS as $reason)<option>{{ $reason }}</option>@endforeach</select></label>
                <button type="submit">Kirim laporan</button>
            </form>
        </details>
    @endif
</section>
@endsection
