@props(['name', 'description' => null, 'color' => null, 'moderator' => false])
@use('App\Support\TagColor')

@php($type = $description === null ? 'span' : 'button')
<{{ $type }} {{ $attributes->class(['identity-tag', 'moderator-tag' => $moderator]) }}
    @if(is_string($color) && preg_match(TagColor::HEX_PATTERN, $color))
        style="--tag-bg: {{ $color }}; --tag-fg: {{ TagColor::textColor($color) }}"
    @endif
    @if($type === 'button')
        type="button" aria-haspopup="dialog" aria-controls="tag-dialog" data-tag-name="{{ '#'.$name }}" data-tag-description="{{ $description }}"
    @endif>{{ '#'.$name }}</{{ $type }}>
