@props(['expression' => null, 'color' => null, 'anonymous' => false, 'preview' => false])
@use('App\Support\Avatar')

@if($anonymous)
    <span class="avatar avatar-anonymous" aria-hidden="true">?</span>
@else
    @php
        $face = Avatar::expression($expression);
        $hex = Avatar::color($color)->hex;
        $image = $face->imageUrl();
    @endphp
    <span class="avatar{{ $preview ? ' avatar-preview' : '' }}"
        @if($image) data-avatar-image @else data-expression="{{ $face->sprite_cell }}" @endif
        style="--avatar-color: {{ $hex }}; @if($image)--avatar-image: url('{{ $image }}')@endif"
        aria-hidden="true"></span>
@endif
