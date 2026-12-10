@props(['field' => 'color', 'label' => 'Warna tag', 'color' => null, 'tagName' => 'arunika', 'moderator' => false])
@use('App\Support\TagColor')

@php
    $value = old($field, $color);
    $value = is_string($value) ? $value : '';
    $previewColor = preg_match(TagColor::HEX_PATTERN, $value) ? $value : $color;
    $defaultColor = $moderator ? '#DCF4EC' : '#EDF0FF';
@endphp
<fieldset class="tag-color-field stack" data-tag-color-field data-default-color="{{ $defaultColor }}">
    <legend>{{ $label }}</legend>
    <div class="row tag-color-inputs">
        <label>Pemilih warna <input type="color" value="{{ $previewColor ?? $defaultColor }}" data-tag-picker></label>
        <label>Kode HEX <input name="{{ $field }}" value="{{ $value }}" pattern="#[0-9A-Fa-f]{6}"
            maxlength="7" placeholder="#RRGGBB" data-tag-hex></label>
    </div>
    <small>Kosongkan kode HEX untuk memakai warna bawaan.</small>
    <div class="row"><span>{{ '@kopisore' }}</span><x-tag-badge :name="$tagName" :color="$previewColor" :moderator="$moderator" data-tag-preview /></div>
</fieldset>
