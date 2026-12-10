@props(['username', 'moderator' => false, 'tagName' => null, 'tagDescription' => null, 'tagColor' => null, 'avatarExpression' => null, 'avatarColor' => null, 'sender' => false])
@use('App\Models\Setting')

@php
    if ($moderator) {
        $tagName = 'moderator';
        $tagDescription = 'Penanda admin Sepens yang membantu menjaga percakapan, meninjau laporan, dan memoderasi konten.';
        $tagColor = Setting::moderatorTagColor();
    }
@endphp
<span class="account-identity">
    <x-avatar :expression="$avatarExpression" :color="$avatarColor" />
    <button type="button" class="profile-trigger" data-profile-username="{{ $username }}"
        aria-haspopup="dialog" aria-controls="profile-dialog">{{ '@'.$username }}</button>
    @if($sender)<span class="sender-badge">Sender</span>@endif
    @if($tagName)
        <x-tag-badge :name="$tagName" :description="$tagDescription" :color="$tagColor" :moderator="$moderator" />
    @endif
</span>
