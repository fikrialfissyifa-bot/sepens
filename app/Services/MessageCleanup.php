<?php
namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

class MessageCleanup
{
    private const LIMIT = 500;
    private const POST = 0;
    private const COMMENT = 1;

    public function store(Closure $write): mixed
    {
        return $this->synchronized(function () use ($write) {
            $result = $write();
            $this->prune(false);

            return $result;
        });
    }

    /** @return array{posts: int, comments: int} */
    public function run(bool $dryRun = false): array
    {
        return $this->synchronized(fn () => $this->prune($dryRun), $dryRun);
    }

    public function synchronized(Closure $action, bool $readOnly = false): mixed
    {
        return DB::transaction(function () use ($action, $readOnly) {
            $lock = DB::table('message_cleanup_lock')->where('id', 1);
            if (DB::getDriverName() === 'sqlite') {
                // SQLite has no row locks. Acquire its write lock before reading the message snapshot.
                if (!$readOnly) {
                    $lock->update(['id' => 1]);
                }
            } else {
                $lock->lockForUpdate()->sole();
            }

            $result = $action();
            if (!$readOnly) {
                DB::afterCommit(fn () => app(MessageAttachments::class)->drain());
            }

            return $result;
        }, 5);
    }

    private function prune(bool $dryRun): array
    {
        $cutoff = now()->subMonthNoOverflow();
        $posts = DB::table('posts')->selectRaw(
            'id, created_at, ? as kind, null as post_id, case when created_at < ? then 1 else 0 end as expired',
            [self::POST, $cutoff]
        );
        $comments = DB::table('comments')->selectRaw(
            'id, created_at, ? as kind, post_id, case when created_at < ? then 1 else 0 end as expired',
            [self::COMMENT, $cutoff]
        );
        $entries = DB::query()->fromSub($posts->unionAll($comments), 'messages')
            ->orderBy('created_at')->orderBy('kind')->orderBy('id')->get();

        $children = [];
        foreach ($entries as $entry) {
            if ((int) $entry->kind === self::COMMENT) {
                $children[$entry->post_id][] = $entry->id;
            }
        }

        $removedPosts = $removedComments = [];
        $remaining = $entries->count();
        $mark = function ($entry) use ($children, &$removedPosts, &$removedComments, &$remaining) {
            if ((int) $entry->kind === self::POST) {
                $removedPosts[$entry->id] = true;
                $remaining--;
                foreach ($children[$entry->id] ?? [] as $id) {
                    if (!isset($removedComments[$id])) {
                        $removedComments[$id] = $entry->id;
                        $remaining--;
                    }
                }
            } elseif (!isset($removedComments[$entry->id])) {
                $removedComments[$entry->id] = $entry->post_id;
                $remaining--;
            }
        };

        foreach ($entries as $entry) {
            if ($entry->expired) {
                $mark($entry);
            }
        }
        foreach ($entries as $entry) {
            if ($remaining <= self::LIMIT) {
                break;
            }
            if ((int) $entry->kind !== self::POST || !isset($removedPosts[$entry->id])) {
                $mark($entry);
            }
        }

        if (!$dryRun) {
            foreach (array_chunk(array_keys($removedPosts), 500) as $ids) {
                DB::table('posts')->whereIn('id', $ids)->delete();
            }
            $standalone = array_filter($removedComments, fn ($postId) => !isset($removedPosts[$postId]));
            foreach (array_chunk(array_keys($standalone), 500) as $ids) {
                DB::table('comments')->whereIn('id', $ids)->delete();
            }
        }

        return ['posts' => count($removedPosts), 'comments' => count($removedComments)];
    }
}
