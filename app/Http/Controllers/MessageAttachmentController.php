<?php
namespace App\Http\Controllers;

use App\Services\MessageAttachments;
use App\Services\MessageCleanup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MessageAttachmentController
{
    public function show(string $attachment)
    {
        return $this->download($attachment, false);
    }

    public function moderate(string $attachment)
    {
        return $this->download($attachment, true);
    }

    public function remove(string $attachment, MessageCleanup $cleanup)
    {
        $cleanup->synchronized(function () use ($attachment) {
            $query = DB::table('message_attachments')->where('id', $attachment);
            $row = $query->first();
            if ($row?->post_id !== null) {
                DB::table('posts')->where('id', $row->post_id)->update(['attachment_removed' => true]);
            } elseif ($row?->comment_id !== null) {
                DB::table('comments')->where('id', $row->comment_id)->update(['attachment_removed' => true]);
            } else {
                return;
            }
            $query->update(['post_id' => null, 'comment_id' => null]);
        });

        return back()->with('notice', 'Lampiran dihapus oleh moderator.');
    }

    private function download(string $attachment, bool $admin)
    {
        $query = DB::table('message_attachments as file')
            ->leftJoin('comments', 'comments.id', '=', 'file.comment_id')
            ->join('posts', 'posts.id', '=', DB::raw('coalesce(file.post_id, comments.post_id)'))
            ->where('file.id', $attachment);
        if (!$admin) {
            $query->where('posts.status', 'published')
                ->where(fn ($query) => $query->whereNull('file.comment_id')->orWhere('comments.hidden', false));
        }
        $file = $query->first(['file.id', 'file.mime']);
        abort_unless($file && isset(MessageAttachments::EXTENSIONS[$file->mime]), 404);

        $disk = Storage::disk('local');
        $path = MessageAttachments::path($file->id);
        abort_unless($disk->exists($path), 404);
        $inline = str_starts_with($file->mime, 'image/') || str_starts_with($file->mime, 'video/');

        return response()->file($disk->path($path), [
            'Content-Type' => $file->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition($inline ? 'inline' : 'attachment', 'lampiran.'.MessageAttachments::EXTENSIONS[$file->mime]);
    }
}
