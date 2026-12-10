<?php
namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Services\MessageAttachments;
use App\Services\MessageCleanup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FeedController
{
    public const REPORTS = ['Spam', 'Kata Kasar', 'Doxxing/Privasi', 'SARA', 'Lainnya'];

    private function visible()
    {
        return Post::where('status', 'published')->latest('id')->with([
            'author:id,username,is_admin,appreciation_tag_id,avatar_expression_id,avatar_color_id',
            'author.appreciationTag:id,name,description,color',
            'attachment:id,post_id,mime',
        ])->withCount('likes');
    }

    public function index(Request $request)
    {
        $query = $request->validate(['q' => 'nullable|string|max:100', 'category' => ['nullable', Rule::in(Post::CATEGORIES)]]);
        $q = $query['q'] ?? '';
        $category = $query['category'] ?? '';
        $posts = $this->visible()->reorder()->orderByDesc('pinned')->latest('id')
            ->when($category, fn ($builder) => $builder->where('category', $category))
            ->when($q !== '', fn ($builder) => $builder->where(fn ($search) => $search
                ->where('content', 'like', "%{$q}%")->orWhere('recipient', 'like', "%{$q}%")))
            ->paginate(12)->withQueryString();
        $likedIds = $this->likedIds($request->user(), $posts->pluck('id')->all());
        return view('feed', compact('posts', 'q', 'category', 'likedIds') + ['settings' => Setting::values()]);
    }

    private function likedIds(?User $user, array $ids): array
    {
        return $user ? DB::table('likes')->where('user_id', $user->id)->whereIn('post_id', $ids)
            ->pluck('post_id')->map(fn ($id) => (int) $id)->all() : [];
    }

    public function show(Request $request, int $post)
    {
        $post = $this->visible()->findOrFail($post);
        $comments = DB::table('comments')->join('users', 'users.id', '=', 'comments.user_id')
            ->leftJoin('appreciation_tags', 'appreciation_tags.id', '=', 'users.appreciation_tag_id')
            ->leftJoin('message_attachments', 'message_attachments.comment_id', '=', 'comments.id')
            ->where('comments.post_id', $post->id)->where('comments.hidden', false)->latest('comments.id')
            ->select('comments.*', 'users.username', 'users.is_admin', 'users.avatar_expression_id', 'users.avatar_color_id',
                'appreciation_tags.name as tag_name', 'appreciation_tags.description as tag_description',
                'appreciation_tags.color as tag_color', 'message_attachments.id as attachment_id',
                'message_attachments.mime as attachment_mime')->paginate(20);
        $likedIds = $this->likedIds($request->user(), [$post->id]);
        return view('post', compact('post', 'comments', 'likedIds'));
    }

    public function send(Request $request, MessageCleanup $cleanup, MessageAttachments $attachments)
    {
        $settings = Setting::values();
        abort_if($settings['maintenance'], 503, 'Pengiriman menfess sedang dijeda.');
        $data = $request->validate([
            'recipient' => 'required|string|max:80', 'category' => ['required', Rule::in(Post::CATEGORIES)],
            'content' => 'required_without:attachment|nullable|string|min:10|max:'.$settings['max_length'],
            'attachment' => 'nullable|file|max:'.MessageAttachments::MAX_KIB,
            'anonymous' => 'nullable|boolean', 'sensitive' => 'nullable|boolean',
            'website' => 'prohibited',
        ], $this->attachmentMessages());
        $file = $data['attachment'] ?? null;
        unset($data['website'], $data['attachment']);
        $data['content'] ??= '';
        Setting::checkWords($data['recipient'], $data['content']);
        $userId = $request->user()->id;
        $key = 'menfess-ip:'.hash('sha256', $request->ip());
        $post = Cache::lock($key.':lock', 20)->block(5, function () use ($key, $userId, $data, $settings, $cleanup, $attachments, $file) {
            if (RateLimiter::tooManyAttempts($key, 3)) {
                $seconds = RateLimiter::availableIn($key);
                throw ValidationException::withMessages(['content' => "Coba kirim lagi dalam {$seconds} detik."]);
            }
            $attachment = $attachments->stage($file);
            try {
                $post = $cleanup->store(function () use ($userId, $data, $settings, $attachments, $attachment) {
                    $user = User::lockForUpdate()->findOrFail($userId);
                    abort_unless($user->canParticipate(), 403);
                    $time = now();
                    $recent = Post::where('user_id', $userId)->where('created_at', '>=', $time->copy()->subHour());
                    foreach ([[10, 3], [60, (int) $settings['hourly_limit']]] as [$minutes, $limit]) {
                        $oldest = (clone $recent)->where('created_at', '>=', $time->copy()->subMinutes($minutes))
                            ->latest('created_at')->offset($limit - 1)->first();
                        if ($oldest) {
                            $seconds = max(1, $oldest->created_at->addMinutes($minutes)->timestamp - $time->timestamp);
                            throw ValidationException::withMessages(['content' => "Coba kirim lagi dalam {$seconds} detik."]);
                        }
                    }
                    if ($data['content'] !== '' && (clone $recent)->where('created_at', '>=', $time->copy()->subMinutes(10))->where('content', $data['content'])->exists()) {
                        throw ValidationException::withMessages(['content' => 'Isi yang sama sudah kamu kirim dalam 10 menit terakhir.']);
                    }
                    $data['anonymous'] = !$user->is_admin && (bool) ($data['anonymous'] ?? false);
                    $data['sensitive'] = (bool) ($data['sensitive'] ?? false);
                    $post = Post::create($data + ['user_id' => $userId, 'status' => $settings['manual'] ? 'pending' : 'published']);
                    $attachments->link($attachment, 'post', $post->id);
                    return $post;
                });
            } finally {
                $attachments->abandon($attachment);
            }
            RateLimiter::hit($key, 600);
            return $post;
        });
        return redirect()->route('feed')->with('notice', $post->status === 'pending' ? 'Menfess dikirim. Menunggu moderasi.' : 'Menfess sudah tayang.');
    }

    public function like(Request $request, int $post)
    {
        $post = $this->visible()->findOrFail($post);
        $data = $request->validate(['liked' => 'required|boolean']);
        $keys = ['post_id' => $post->id, 'user_id' => $request->user()->id];
        if ($data['liked']) {
            DB::table('likes')->insertOrIgnore($keys);
        } else {
            DB::table('likes')->where($keys)->delete();
        }
        return response()->json(['liked' => (bool) $data['liked'], 'count' => $post->likes()->count()]);
    }

    public function comment(Request $request, int $post, MessageCleanup $cleanup, MessageAttachments $attachments)
    {
        $data = $request->validate([
            'content' => 'required_without:attachment|nullable|string|min:2|max:500',
            'attachment' => 'nullable|file|max:'.MessageAttachments::MAX_KIB,
        ], $this->attachmentMessages());
        $content = $data['content'] ?? '';
        Setting::checkWords($content);
        $attachment = $attachments->stage($data['attachment'] ?? null);
        try {
            $cleanup->store(function () use ($request, $post, $content, $attachments, $attachment) {
                Post::where('status', 'published')->findOrFail($post);
                $comment = DB::table('comments')->insertGetId([
                    'content' => $content, 'post_id' => $post, 'user_id' => $request->user()->id, 'created_at' => now(),
                ]);
                $attachments->link($attachment, 'comment', $comment);
            });
        } finally {
            $attachments->abandon($attachment);
        }
        if (!Post::whereKey($post)->exists()) {
            return redirect()->route('feed')->with('notice', 'Menfess ini sudah dibersihkan bersama komentarnya.');
        }

        return back()->with('notice', 'Komentar terkirim.');
    }

    private function attachmentMessages(): array
    {
        return [
            'content.required_without' => 'Isi teks atau tambahkan lampiran.',
            'attachment.file' => 'Lampiran harus berupa file.',
            'attachment.uploaded' => 'Lampiran gagal diunggah. Ukuran maksimum 50 MB.',
            'attachment.max' => 'Ukuran lampiran maksimal 50 MB.',
        ];
    }

    public function report(Request $request, int $post)
    {
        $post = $this->visible()->findOrFail($post);
        $data = $request->validate(['reason' => ['required', Rule::in(self::REPORTS)]]);
        DB::table('reports')->insertOrIgnore($data + ['post_id' => $post->id, 'user_id' => $request->user()->id, 'created_at' => now()]);
        return back()->with('notice', 'Laporan tercatat untuk ditinjau admin.');
    }
}
