<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PharData;
use Throwable;

class MessageAttachments
{
    public const MAX_KIB = 51200;

    public const EXTENSIONS = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'video/mp4' => 'mp4', 'video/webm' => 'webm', 'application/pdf' => 'pdf', 'text/plain' => 'txt',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];

    public function stage(?UploadedFile $file): ?string
    {
        if (!$file) {
            return null;
        }
        $mime = $this->detectMime($file);
        if (!$mime) {
            throw ValidationException::withMessages(['attachment' => 'Format lampiran tidak didukung.']);
        }

        $id = (string) Str::uuid();
        DB::table('message_attachments')->insert([
            'id' => $id, 'mime' => $mime, 'bytes' => $file->getSize(), 'purge_after' => now()->addDay(),
        ]);
        try {
            if (Storage::disk('local')->putFileAs('message-attachments', $file, $id) !== false) {
                return $id;
            }
        } catch (Throwable $error) {
            report($error);
        }
        $this->abandon($id);
        throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan. Silakan coba lagi.']);
    }

    public function link(?string $id, string $parent, int $parentId): void
    {
        if ($id !== null) {
            $linked = $this->orphans()->where('id', $id)->where('purge_after', '>', now())->update([
                $parent.'_id' => $parentId, 'purge_after' => null,
            ]);
            if (!$linked) {
                throw ValidationException::withMessages(['attachment' => 'Lampiran tidak tersedia. Silakan unggah ulang.']);
            }
        }
    }

    public function abandon(?string $id): void
    {
        if ($id !== null && $this->orphans()->where('id', $id)->whereNotNull('purge_after')
            ->update(['purge_after' => null])) {
            $this->drain();
        }
    }

    public function drain(): void
    {
        try {
            $this->orphans()->where(fn ($query) => $query->whereNull('purge_after')->orWhere('purge_after', '<=', now()))
                ->chunkById(100, function ($files) {
                    $disk = Storage::disk('local');
                    foreach ($files as $file) {
                        try {
                            $path = self::path($file->id);
                            if ($disk->delete($path) || $disk->missing($path)) {
                                $this->orphans()->where('id', $file->id)->delete();
                            }
                        } catch (Throwable $error) {
                            report($error);
                        }
                    }
                });
        } catch (Throwable $error) {
            report($error);
        }
    }

    public static function path(string $id): string
    {
        return 'message-attachments/'.$id;
    }

    private function orphans()
    {
        return DB::table('message_attachments')->whereNull('post_id')->whereNull('comment_id');
    }

    private function detectMime(UploadedFile $file): ?string
    {
        $path = $file->getPathname();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (in_array($mime, ['application/zip', 'application/x-zip-compressed'], true)
            || str_starts_with((string) $mime, 'application/vnd.openxmlformats-')) {
            return $this->officeMime($path);
        }

        return isset(self::EXTENSIONS[$mime]) ? $mime : null;
    }

    private function officeMime(string $path): ?string
    {
        try {
            $archive = new PharData($path);
            $manifest = $archive['[Content_Types].xml'];
            if ($manifest->getSize() > 262144) {
                return null;
            }
            $types = $manifest->getContent();
            foreach ([
                'word/document.xml' => 'wordprocessingml.document',
                'xl/workbook.xml' => 'spreadsheetml.sheet',
                'ppt/presentation.xml' => 'presentationml.presentation',
            ] as $entry => $package) {
                if (isset($archive[$entry]) && str_contains($types, 'application/vnd.openxmlformats-officedocument.'.$package.'.main+xml')) {
                    return 'application/vnd.openxmlformats-officedocument.'.$package;
                }
            }
        } catch (Throwable) {
            // Invalid archive or missing manifest.
        }

        return null;
    }
}
