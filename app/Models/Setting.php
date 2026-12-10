<?php
namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Setting
{
    public const MODERATOR_TAG_COLOR = 'moderator_tag_color';

    public static function moderatorTagColor(): ?string
    {
        $rgb = once(fn () => DB::table('settings')->where('name', self::MODERATOR_TAG_COLOR)->value('value'));

        return $rgb === null ? null : sprintf('#%06X', $rgb);
    }

    public static function values(): array
    {
        return DB::table('settings')->pluck('value', 'name')->all() + [
            'max_length' => 500, 'hourly_limit' => 12, 'manual' => 1, 'maintenance' => 0,
        ];
    }

    public static function checkWords(string ...$texts): void
    {
        foreach (DB::table('bad_words')->pluck('word') as $word) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'(?![\p{L}\p{N}])/iu', implode(' ', $texts))) {
                throw ValidationException::withMessages(['content' => 'Pesan memuat istilah yang dibatasi aturan komunitas.']);
            }
        }
    }
}
