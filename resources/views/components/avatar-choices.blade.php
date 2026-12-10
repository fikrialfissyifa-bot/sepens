@props(['expression', 'color'])
@use('App\Support\Avatar')

<fieldset class="avatar-options">
    <legend>Ekspresi</legend>
    <div class="row">
        @foreach(Avatar::expressions() as $choice)
            <label class="avatar-choice">
                <input type="radio" name="avatar_expression_id" value="{{ $choice->id }}"
                    data-sprite-cell="{{ $choice->sprite_cell }}" data-face-url="{{ $choice->imageUrl() }}"
                    @checked($expression->id === $choice->id) required>
                <span>{{ $choice->name }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
<fieldset class="avatar-options">
    <legend>Warna</legend>
    <div class="row">
        @foreach(Avatar::colors() as $choice)
            <label class="avatar-choice">
                <input type="radio" name="avatar_color_id" value="{{ $choice->id }}"
                    data-avatar-color="{{ $choice->hex }}" @checked($color->id === $choice->id) required>
                <span><span class="avatar-swatch" style="--swatch: {{ $choice->hex }}" aria-hidden="true"></span>{{ $choice->name }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
