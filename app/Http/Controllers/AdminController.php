<?php
namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'accounts');
        $data = match ($tab) {
            'accounts' => ['accounts' => User::where('is_admin', false)
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(15)],
            'posts' => ['posts' => Post::orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(15)],
            'comments' => ['comments' => DB::table('comments')->latest('id')->paginate(15)],
            'reports' => ['reports' => DB::table('reports')->orderBy('resolved')->latest('id')->paginate(15)],
            'settings' => ['settings' => Setting::values(), 'words' => DB::table('bad_words')->orderBy('word')->paginate(20)],
            default => abort(404),
        };
        $stats = [
            'Antrean KTM' => User::where('status', 'pending')->count(),
            'Menfess hari ini' => Post::whereDate('created_at', today())->count(),
            'Kategori terpopuler' => Post::where('status', 'published')->select('category')
                ->selectRaw('COUNT(*) AS total')->groupBy('category')->orderByDesc('total')->orderBy('category')->first()?->category ?? '—',
            'Laporan terbuka' => DB::table('reports')->where('resolved', false)->count(),
        ];
        return view('admin', compact('tab', 'stats') + $data);
    }

    public function ktm(User $user)
    {
        abort_if($user->is_admin || !$user->ktm || Storage::disk('local')->missing($user->ktm), 404);
        $mime = Storage::disk('local')->mimeType($user->ktm);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true), 404);
        return Storage::disk('local')->response($user->ktm, 'ktm.'.$user->id.'.'.match ($mime) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', default => 'pdf',
        }, [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function account(Request $request, User $user)
    {
        abort_if($user->is_admin, 403);
        $data = $request->validate([
            'action' => 'required|in:approved,rejected,suspended,pending',
            'reason' => 'required_if:action,rejected|nullable|string|max:500',
            'ktm_version' => 'nullable|string|max:64',
        ]);
        DB::transaction(function () use ($user, $data) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            $allowed = match ($current->status) {
                'pending' => ['approved', 'rejected', 'suspended'],
                'approved' => ['suspended', 'rejected'],
                'rejected' => ['suspended'],
                'suspended' => ['pending'],
            };
            abort_unless(in_array($data['action'], $allowed, true), 409, 'Status akun sudah berubah.');
            if ($current->ktm) {
                abort_unless(hash_equals(hash('sha256', $current->ktm), $data['ktm_version'] ?? ''), 409, 'KTM sudah berubah. Muat ulang halaman.');
            }
            $current->update(['status' => $data['action'], 'reason' => $data['reason'] ?? null]);
        });
        return back()->with('notice', 'Status akun diperbarui.');
    }

    public function post(Request $request, Post $post)
    {
        $data = $request->validate(['action' => 'required|in:published,rejected,hidden,pin,unpin,delete']);
        match ($data['action']) {
            'delete' => $post->delete(),
            'pin', 'unpin' => $post->update(['pinned' => $data['action'] === 'pin']),
            default => $post->update(['status' => $data['action']]),
        };
        return back()->with('notice', 'Moderasi menfess disimpan.');
    }

    public function comment(Request $request, int $id)
    {
        $data = $request->validate(['action' => 'required|in:hide,show,delete']);
        $comment = DB::table('comments')->where('id', $id);
        abort_unless($comment->exists(), 404);
        if ($data['action'] === 'delete') {
            $comment->delete();
        } else {
            $comment->update(['hidden' => $data['action'] === 'hide']);
        }
        return back()->with('notice', 'Moderasi komentar disimpan.');
    }

    public function report(int $id)
    {
        DB::table('reports')->where('id', $id)->update(['resolved' => true]);
        return back()->with('notice', 'Laporan ditandai selesai.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'max_length' => 'required|integer|between:10,2000', 'hourly_limit' => 'required|integer|between:1,60',
            'manual' => 'required|boolean', 'maintenance' => 'required|boolean',
        ]);
        $rows = [];
        foreach ($data as $name => $value) {
            $rows[] = ['name' => $name, 'value' => (int) $value];
        }
        DB::table('settings')->upsert($rows, ['name'], ['value']);
        return back()->with('notice', 'Pengaturan disimpan.');
    }

    public function word(Request $request, ?int $id = null)
    {
        $unique = Rule::unique('bad_words');
        if ($id !== null) {
            $unique->ignore($id);
            abort_unless(DB::table('bad_words')->where('id', $id)->exists(), 404);
            if ($request->input('action') === 'delete') {
                DB::table('bad_words')->where('id', $id)->delete();
                return back()->with('notice', 'Istilah dihapus.');
            }
        }
        $data = $request->validate(['word' => ['required', 'string', 'max:80', $unique]]);
        if ($id === null) {
            DB::table('bad_words')->insert($data);
        } else {
            DB::table('bad_words')->where('id', $id)->update($data);
        }
        return back()->with('notice', 'Kamus diperbarui.');
    }
}
