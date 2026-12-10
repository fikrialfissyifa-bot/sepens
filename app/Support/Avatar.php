<?php
namespace App\Support;

use App\Models\AvatarColor;
use App\Models\AvatarExpression;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Avatar
{
    public static function expressions()
    {
        return once(fn () => AvatarExpression::orderBy('id')->get()->keyBy('id'));
    }

    public static function colors()
    {
        return once(fn () => AvatarColor::orderBy('id')->get()->keyBy('id'));
    }

    public static function expression(mixed $id): AvatarExpression
    {
        $choices = self::expressions();

        return (is_int($id) || is_string($id) ? $choices->get($id) : null)
            ?? $choices->firstWhere('is_default', true);
    }

    public static function color(mixed $id): AvatarColor
    {
        $choices = self::colors();

        return (is_int($id) || is_string($id) ? $choices->get($id) : null)
            ?? $choices->firstWhere('is_default', true);
    }

    public static function save(Request $request, User $user, bool $selfEdit): void
    {
        $choices = $request->validate([
            'avatar_expression_id' => ['bail', 'required', 'integer', Rule::exists('avatar_expressions', 'id')],
            'avatar_color_id' => ['bail', 'required', 'integer', Rule::exists('avatar_colors', 'id')],
        ], [
            'avatar_expression_id.*' => 'Pilih ekspresi yang tersedia.',
            'avatar_color_id.*' => 'Pilih warna yang tersedia.',
        ]);

        DB::transaction(function () use ($choices, $user, $selfEdit) {
            if (!AvatarExpression::whereKey($choices['avatar_expression_id'])->sharedLock()->first()) {
                throw ValidationException::withMessages(['avatar_expression_id' => 'Ekspresi sudah tidak tersedia.']);
            }
            if (!AvatarColor::whereKey($choices['avatar_color_id'])->sharedLock()->first()) {
                throw ValidationException::withMessages(['avatar_color_id' => 'Warna sudah tidak tersedia.']);
            }

            $current = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($current->is_admin || ($selfEdit && !$current->isApprovedMember()), 403);
            if ($selfEdit && !$current->welcome_completed_at) {
                $choices['welcome_completed_at'] = now();
            }
            $current->update($choices);
        }, 3);
    }
}
