<<<<<<< HEAD
@extends('layout')
@section('title', 'Moderasi')
@section('body')
<h1 class="section-heading">Panel moderasi</h1>
<div class="stats">@foreach($stats as $label => $value)<div class="card"><small>{{ $label }}</small><strong>{{ $value }}</strong></div>@endforeach</div>
<nav class="tabs chips" aria-label="Menu moderasi">
    @foreach(['accounts'=>'Kelola Akun','tags'=>'Kelola Tag','avatars'=>'Kelola Avatar','posts'=>'Menfess','comments'=>'Komentar','reports'=>'Laporan','settings'=>'Pengaturan'] as $key => $label)
        <a @if($tab === $key) aria-current="page" @endif href="{{ route('admin', ['tab'=>$key]) }}">{{ $label }}</a>
    @endforeach
</nav>
<div class="stack">
@if($tab === 'accounts')
    @forelse($accounts as $account)
        <section class="card stack">
            <div class="row between"><h3>{{ $account->real_name }} <small>{{ '@'.$account->username }}</small></h3><span class="badge">{{ $account->status }}</span></div>
            <div class="row">
                <x-avatar :expression="$account->avatar_expression_id" :color="$account->avatar_color_id" />
                <a class="btn" href="{{ route('admin.account.avatar', $account) }}">Ubah avatar</a>
                <form action="{{ route('admin.account.avatar.reset', $account) }}" method="post">@csrf
                    <button type="submit">Reset ke bawaan</button>
                </form>
            </div>
            @if($account->nrp || $account->email)<small>{{ implode(' · ', array_filter([$account->nrp, $account->email])) }}</small>@endif
            @if($account->reason)<p>{{ $account->reason }}</p>@endif
            @if($account->ktm)<a target="_blank" rel="noopener" href="{{ route('admin.ktm', $account) }}">Buka pratinjau KTM ↗</a>@endif
            <form class="row" action="{{ route('admin.account', $account) }}" method="post">@csrf
                @if($account->ktm)<input type="hidden" name="ktm_version" value="{{ hash('sha256', $account->ktm) }}">@endif
                @if(in_array($account->status, ['pending', 'approved']))
                    <input name="reason" aria-label="Alasan penolakan" placeholder="Alasan jika ditolak" maxlength="500">
                    @if($account->status === 'pending')<button type="submit" class="primary" name="action" value="approved">Setujui</button>@endif
                    <button type="submit" name="action" value="rejected">Tolak / cabut verifikasi</button>
                @endif
                @if($account->status === 'suspended')
                    <button type="submit" name="action" value="pending">Kembalikan ke antrean</button>
                @else
                    <button type="submit" name="action" value="suspended">Tangguhkan</button>
                @endif
            </form>
            <form class="row" action="{{ route('admin.account.tag', $account) }}" method="post">@csrf
                <label>Tag apresiasi
                    <select name="appreciation_tag_id">
                        <option value="">Tanpa tag</option>
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" @selected($account->appreciation_tag_id == $tag->id)>{{ '#'.$tag->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Simpan tag</button>
            </form>
        </section>
    @empty<div class="card">Belum ada akun mahasiswa.</div>@endforelse
    {{ $accounts->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'tags')
    <div class="row between">
        <h2>Kelola Tag</h2>
        <a class="btn primary" href="{{ route('admin', ['tab' => 'tags', 'create' => 1]) }}">Tambah tag</a>
    </div>
    @if($editingTag || request()->boolean('create'))
        @php
            $tagName = old('name', $editingTag?->name);
            $tagDescription = old('description', $editingTag?->description);
        @endphp
        <section class="card stack">
            <h3>{{ $editingTag ? 'Edit tag' : 'Tambah tag' }}</h3>
            <form class="stack" action="{{ route('admin.tag.save', $editingTag ? ['tag' => $editingTag] : []) }}" method="post">@csrf
                <label>Nama tag<input name="name" value="{{ is_string($tagName) ? $tagName : '' }}" placeholder="arunika" required></label>
                <label>Keterangan<textarea name="description" maxlength="300" rows="3" required>{{ is_string($tagDescription) ? $tagDescription : '' }}</textarea></label>
                <x-tag-color-field :color="$editingTag?->color" :tag-name="$editingTag?->name ?? 'arunika'" />
                <div class="row">
                    <button type="submit" class="primary">Simpan tag</button>
                    <a class="btn" href="{{ route('admin', ['tab' => 'tags']) }}">Batal</a>
                </div>
            </form>
        </section>
    @endif
    @forelse($tags as $tag)
        <section class="card stack">
            <div class="row between">
                <h3><x-tag-badge :name="$tag->name" :description="$tag->description" :color="$tag->color" /></h3>
                <a class="btn" href="{{ route('admin', ['tab' => 'tags', 'edit' => $tag->id]) }}" aria-label="Edit #{{ $tag->name }}">Edit</a>
            </div>
            <p class="message">{{ $tag->description }}</p>
        </section>
    @empty
        <div class="card">Belum ada tag apresiasi.</div>
    @endforelse
    <form class="card stack" action="{{ route('admin.tag.moderator-color') }}" method="post">@csrf
        <x-tag-color-field field="moderator_color" label="Warna #moderator" tag-name="moderator"
            :color="\App\Models\Setting::moderatorTagColor()" moderator />
        <div><button type="submit" class="primary">Simpan warna #moderator</button></div>
    </form>
@elseif($tab === 'avatars')
    @include('admin.avatar-catalog')
@elseif($tab === 'posts')
    @if(request()->filled('post'))<a class="back-link" href="{{ route('admin', ['tab'=>'posts']) }}">← Semua menfess</a>@endif
    @forelse($posts as $post)
        <section class="card stack">
            <div class="row between"><h3>#{{ $post->id }} · Untuk {{ $post->recipient }}</h3><span class="badge">{{ $post->status }}</span></div>
            <small>Akun #{{ $post->user_id }} · {{ $post->category }} @if($post->pinned) · Disematkan @endif</small>
            @if($post->content !== '')<p class="message">{{ $post->content }}</p>@endif
            <x-message-attachment :id="$post->attachment?->id" :mime="$post->attachment?->mime"
                :removed="$post->attachment_removed" :empty="$post->content === ''" admin />
            <form class="row" action="{{ route('admin.post', $post) }}" method="post">@csrf
                <button type="submit" class="primary" name="action" value="published">Tayangkan</button>
                <button type="submit" name="action" value="rejected">Tolak</button>
                <button type="submit" name="action" value="hidden">Sembunyikan</button>
                <button type="submit" name="action" value="{{ $post->pinned ? 'unpin' : 'pin' }}">{{ $post->pinned ? 'Lepas sematan' : 'Sematkan' }}</button>
                <button type="submit" class="danger" name="action" value="delete" data-confirm="Hapus menfess dan seluruh interaksinya?">Hapus</button>
            </form>
        </section>
    @empty<div class="card">Belum ada menfess.</div>@endforelse
    {{ $posts->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'comments')
    @forelse($comments as $comment)
        <section class="card stack">
            <small>Komentar #{{ $comment->id }} · Menfess #{{ $comment->post_id }} · Akun #{{ $comment->user_id }} · {{ $comment->hidden ? 'Disembunyikan' : 'Tampil' }}</small>
            @if($comment->content !== '')<p class="message">{{ $comment->content }}</p>@endif
            <x-message-attachment :id="$comment->attachment_id" :mime="$comment->attachment_mime"
                :removed="$comment->attachment_removed" :empty="$comment->content === ''" admin />
            <form method="post" class="row" action="{{ route('admin.comment', $comment->id) }}">@csrf
                <button type="submit" name="action" value="{{ $comment->hidden ? 'show' : 'hide' }}">{{ $comment->hidden ? 'Tampilkan' : 'Sembunyikan' }}</button>
                <button type="submit" class="danger" name="action" value="delete" data-confirm="Hapus komentar ini?">Hapus</button>
            </form>
        </section>
    @empty<div class="card">Belum ada komentar.</div>@endforelse
    {{ $comments->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'reports')
    @forelse($reports as $report)
        <section class="card row between">
            <div><a href="{{ route('admin', ['tab' => 'posts', 'post' => $report->post_id]) }}">Menfess #{{ $report->post_id }}</a><p>{{ $report->reason }} · Akun pelapor #{{ $report->user_id }}</p></div>
            @if($report->resolved)<span class="badge">Selesai</span>@else
                <form method="post" action="{{ route('admin.report', $report->id) }}">@csrf<button type="submit">Tandai selesai</button></form>
            @endif
        </section>
    @empty<div class="card">Belum ada laporan.</div>@endforelse
    {{ $reports->appends(['tab'=>$tab])->links('pager') }}
@else
    <section class="card stack">
        <h2>Pengaturan pengiriman</h2>
        <form class="stack" method="post" action="{{ route('admin.settings') }}">@csrf
            <div class="twocol">
                <label>Karakter maksimal<input type="number" name="max_length" min="10" max="2000" value="{{ $settings['max_length'] }}" required></label>
                <label>Kiriman per akun per jam<input type="number" name="hourly_limit" min="1" max="60" value="{{ $settings['hourly_limit'] }}" required></label>
                <label>Mode tayang<select name="manual"><option value="1" @selected($settings['manual'])>Persetujuan manual</option><option value="0" @selected(!$settings['manual'])>Tayang otomatis</option></select></label>
                <label>Pengiriman<select name="maintenance"><option value="0" @selected(!$settings['maintenance'])>Terbuka</option><option value="1" @selected($settings['maintenance'])>Dijeda</option></select></label>
            </div>
            <button type="submit" class="primary">Simpan pengaturan</button>
        </form>
    </section>
    <section class="card stack">
        <h2>Kamus kata terlarang</h2>
        <form method="post" class="row" action="{{ route('admin.word') }}">@csrf
            <input name="word" aria-label="Istilah baru" maxlength="80" required placeholder="Tambahkan kata atau frasa"><button type="submit" class="primary">Tambah</button>
        </form>
        @foreach($words as $word)
            <form method="post" class="row" action="{{ route('admin.word', $word->id) }}">@csrf
                <input name="word" aria-label="Istilah" maxlength="80" value="{{ $word->word }}" required><button type="submit">Simpan</button>
                <button type="submit" class="danger" name="action" value="delete" formnovalidate>Hapus</button>
            </form>
        @endforeach
        {{ $words->appends(['tab'=>$tab])->links('pager') }}
    </section>
@endif
</div>
@endsection
=======
@extends('layout')
@section('title', 'Moderasi')
@section('body')
<h1>Panel moderasi</h1>
<div class="stats">@foreach($stats as $label => $value)<div class="card"><small>{{ $label }}</small><strong>{{ $value }}</strong></div>@endforeach</div>
<nav class="tabs chips" aria-label="Menu moderasi">
    @foreach(['accounts'=>'Verifikasi KTM','posts'=>'Menfess','comments'=>'Komentar','reports'=>'Laporan','settings'=>'Pengaturan'] as $key => $label)
        <a class="{{ $tab === $key ? 'active' : '' }}" href="{{ route('admin', ['tab'=>$key]) }}">{{ $label }}</a>
    @endforeach
</nav>
<div class="stack">
@if($tab === 'accounts')
    @forelse($accounts as $account)
        <section class="card stack">
            <div class="row between"><h3>{{ $account->real_name }} <small>{{ '@'.$account->username }}</small></h3><span class="badge">{{ $account->status }}</span></div>
            @if($account->nrp || $account->email)<small>{{ implode(' · ', array_filter([$account->nrp, $account->email])) }}</small>@endif
            @if($account->reason)<p>{{ $account->reason }}</p>@endif
            @if($account->ktm)<a target="_blank" rel="noopener" href="{{ route('admin.ktm', $account) }}">Buka pratinjau KTM ↗</a>@endif
            <form class="row" action="{{ route('admin.account', $account) }}" method="post">@csrf
                @if($account->ktm)<input type="hidden" name="ktm_version" value="{{ hash('sha256', $account->ktm) }}">@endif
                @if(in_array($account->status, ['pending', 'approved']))
                    <input name="reason" aria-label="Alasan penolakan" placeholder="Alasan jika ditolak" maxlength="500">
                    @if($account->status === 'pending')<button class="primary" name="action" value="approved">Setujui</button>@endif
                    <button name="action" value="rejected">Tolak / cabut verifikasi</button>
                @endif
                @if($account->status === 'suspended')
                    <button name="action" value="pending">Kembalikan ke antrean</button>
                @else
                    <button name="action" value="suspended">Tangguhkan</button>
                @endif
            </form>
        </section>
    @empty<div class="card">Belum ada akun mahasiswa.</div>@endforelse
    {{ $accounts->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'posts')
    @forelse($posts as $post)
        <section class="card stack">
            <div class="row between"><h3>#{{ $post->id }} · Untuk {{ $post->recipient }}</h3><span class="badge">{{ $post->status }}</span></div>
            <small>Akun #{{ $post->user_id }} · {{ $post->category }} @if($post->pinned) · Disematkan @endif</small>
            <p class="message">{{ $post->content }}</p>
            <form class="row" action="{{ route('admin.post', $post) }}" method="post">@csrf
                <button class="primary" name="action" value="published">Tayangkan</button>
                <button name="action" value="rejected">Tolak</button>
                <button name="action" value="hidden">Sembunyikan</button>
                <button name="action" value="{{ $post->pinned ? 'unpin' : 'pin' }}">{{ $post->pinned ? 'Lepas sematan' : 'Sematkan' }}</button>
                <button class="danger" name="action" value="delete" data-confirm="Hapus menfess dan seluruh interaksinya?">Hapus</button>
            </form>
        </section>
    @empty<div class="card">Belum ada menfess.</div>@endforelse
    {{ $posts->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'comments')
    @forelse($comments as $comment)
        <section class="card stack">
            <small>Komentar #{{ $comment->id }} · Menfess #{{ $comment->post_id }} · Akun #{{ $comment->user_id }} · {{ $comment->hidden ? 'Disembunyikan' : 'Tampil' }}</small>
            <p class="message">{{ $comment->content }}</p>
            <form method="post" class="row" action="{{ route('admin.comment', $comment->id) }}">@csrf
                <button name="action" value="{{ $comment->hidden ? 'show' : 'hide' }}">{{ $comment->hidden ? 'Tampilkan' : 'Sembunyikan' }}</button>
                <button class="danger" name="action" value="delete" data-confirm="Hapus komentar ini?">Hapus</button>
            </form>
        </section>
    @empty<div class="card">Belum ada komentar.</div>@endforelse
    {{ $comments->appends(['tab'=>$tab])->links('pager') }}
@elseif($tab === 'reports')
    @forelse($reports as $report)
        <section class="card row between">
            <div><a href="{{ route('post', $report->post_id) }}">Menfess #{{ $report->post_id }}</a><p>{{ $report->reason }} · Akun pelapor #{{ $report->user_id }}</p></div>
            @if($report->resolved)<span class="badge">Selesai</span>@else
                <form method="post" action="{{ route('admin.report', $report->id) }}">@csrf<button>Tandai selesai</button></form>
            @endif
        </section>
    @empty<div class="card">Belum ada laporan.</div>@endforelse
    {{ $reports->appends(['tab'=>$tab])->links('pager') }}
@else
    <section class="card stack">
        <h2>Pengaturan pengiriman</h2>
        <form class="stack" method="post" action="{{ route('admin.settings') }}">@csrf
            <div class="twocol">
                <label>Karakter maksimal<input type="number" name="max_length" min="10" max="2000" value="{{ $settings['max_length'] }}" required></label>
                <label>Kiriman per akun per jam<input type="number" name="hourly_limit" min="1" max="60" value="{{ $settings['hourly_limit'] }}" required></label>
                <label>Mode tayang<select name="manual"><option value="1" @selected($settings['manual'])>Persetujuan manual</option><option value="0" @selected(!$settings['manual'])>Tayang otomatis</option></select></label>
                <label>Pengiriman<select name="maintenance"><option value="0" @selected(!$settings['maintenance'])>Terbuka</option><option value="1" @selected($settings['maintenance'])>Dijeda</option></select></label>
            </div>
            <button class="primary">Simpan pengaturan</button>
        </form>
    </section>
    <section class="card stack">
        <h2>Kamus kata terlarang</h2>
        <form method="post" class="row" action="{{ route('admin.word') }}">@csrf
            <input name="word" aria-label="Istilah baru" maxlength="80" required placeholder="Tambahkan kata atau frasa"><button class="primary">Tambah</button>
        </form>
        @foreach($words as $word)
            <form method="post" class="row" action="{{ route('admin.word', $word->id) }}">@csrf
                <input name="word" aria-label="Istilah" maxlength="80" value="{{ $word->word }}" required><button>Simpan</button>
                <button class="danger" name="action" value="delete" formnovalidate>Hapus</button>
            </form>
        @endforeach
        {{ $words->appends(['tab'=>$tab])->links('pager') }}
    </section>
@endif
</div>
@endsection
>>>>>>> 194d227902692c56fa06750482b710a6686b4fc9
