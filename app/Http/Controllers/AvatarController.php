<?php
namespace App\Http\Controllers;

use App\Models\AvatarExpression;
use App\Models\User;
use App\Support\Avatar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AvatarController
{
    public function welcome(Request $request)
    {
        return $request->user()->needsWelcome() ? view('welcome') : redirect()->route('feed');
    }

    public function edit(Request $request)
    {
        return view('avatar', ['member' => $request->user()]);
    }

    public function skip(Request $request)
    {
        User::whereKey($request->user()->id)->where('is_admin', false)->where('status', 'approved')
            ->whereNull('welcome_completed_at')->update(['welcome_completed_at' => now()]);

        return redirect()->route('feed');
    }

    public function save(Request $request)
    {
        $user = $request->user();
        Avatar::save($request, $user, true);

        if ($request->expectsJson()) {
            $user->refresh();
            $expression = Avatar::expression($user->avatar_expression_id);
            $color = Avatar::color($user->avatar_color_id);

            return response()->json([
                'expressionId' => $expression->id,
                'spriteCell' => $expression->sprite_cell,
                'faceUrl' => $expression->imageUrl(),
                'colorId' => $color->id,
                'avatarColor' => $color->hex,
            ]);
        }

        return redirect()->route('feed')->with('notice', 'Avatar berhasil disimpan.');
    }

    public function image(AvatarExpression $expression, string $file)
    {
        $path = $expression->image_path;
        $disk = Storage::disk('local');
        abort_unless($path && basename($path) === $file && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => str_ends_with($file, '.webp') ? 'image/webp' : 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function editMember(User $user)
    {
        abort_if($user->is_admin, 403);

        return view('avatar', ['member' => $user, 'panel' => true]);
    }

    public function saveMember(Request $request, User $user)
    {
        abort_if($user->is_admin, 403);
        Avatar::save($request, $user, false);

        return redirect()->route('admin', ['tab' => 'accounts'])->with('notice', 'Avatar member disimpan.');
    }

    public function resetMember(User $user)
    {
        abort_if($user->is_admin, 403);
        User::whereKey($user->id)->where('is_admin', false)->update([
            'avatar_expression_id' => null,
            'avatar_color_id' => null,
        ]);

        return back()->with('notice', 'Avatar member dikembalikan ke bawaan.');
    }
}
