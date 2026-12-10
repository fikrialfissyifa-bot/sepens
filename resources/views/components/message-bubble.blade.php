@props([
    'category',
    'text',
    'attachment' => null,
    'mime' => null,
    'removed' => false,
    'sensitive' => false,
    'foldAttachment' => false,
])

@php
    $tone = match ($category) {
        'Bucin' => 'pink',
        'Curhat' => 'blue',
        'Tanya Tugas' => 'lime',
        default => 'silver',
    };
    $hasText = $text !== '';
    $compact = $hasText && !$attachment && mb_strlen($text) <= 38 && !str_contains($text, "\n");
@endphp

@if($hasText || $attachment || $removed)
    <div {{ $attributes->class(['message-bubble', 'message-bubble--compact' => $compact]) }} data-tone="{{ $tone }}">
        @if($hasText)<p class="message">{{ $text }}</p>@endif
        @if($foldAttachment && $attachment)
            <details data-sensitive-attachment>
                <summary>Tampilkan lampiran sensitif</summary>
                <x-message-attachment :id="$attachment" :mime="$mime" sensitive />
            </details>
        @elseif($attachment || !$hasText)
            <x-message-attachment :id="$attachment" :mime="$mime"
                :removed="$removed" :empty="!$hasText" :sensitive="$sensitive" />
        @endif
    </div>
@endif
