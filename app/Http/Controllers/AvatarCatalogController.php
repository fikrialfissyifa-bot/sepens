<?php
namespace App\Http\Controllers;

use App\Models\AvatarColor;
use App\Models\AvatarExpression;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AvatarCatalogController
{
    public function form(string $kind, ?int $id = null)
    {
        $option = $id === null ? null : $this->model($kind)::findOrFail($id);

        return view('admin.avatar-form', compact('kind', 'option'));
    }

    public function save(Request $request, string $kind, ?int $id = null)
    {
        $model = $this->model($kind);
        $option = $id === null ? new $model : $model::findOrFail($id);
        $expression = $kind === 'expression';
        $rules = $expression
            ? ['image' => [$id === null ? 'required' : 'nullable', 'image', 'mimes:png,webp', 'max:1024']]
            : ['hex' => ['required', 'string', 'regex:/^#[a-f0-9]{6}$/iD']];
        $data = $request->validate(['name' => ['required', 'string', 'max:60']] + $rules, [
            'name.*' => 'Nama wajib diisi dan maksimal 60 karakter.',
            'image.required' => 'Unggah gambar wajah PNG atau WebP.',
            'image.image' => 'Gunakan gambar PNG atau WebP.',
            'image.mimes' => 'Gunakan gambar PNG atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 1 MB.',
            'hex.*' => 'Masukkan kode HEX enam digit, misalnya #FF4C19.',
        ]);

        $path = null;
        if ($expression && $request->hasFile('image')) {
            $image = $request->file('image');
            if (!$this->supportsTransparency($image->get())) {
                throw ValidationException::withMessages(['image' => 'Gambar wajah harus mendukung latar transparan.']);
            }
            $path = $image->store('avatar-expressions', 'local');
            if (!$path) {
                throw ValidationException::withMessages(['image' => 'Gambar gagal disimpan. Coba lagi.']);
            }
        }

        try {
            $oldPath = DB::transaction(function () use ($option, $path, $data, $expression) {
                $current = $option->exists ? $option->newQuery()->lockForUpdate()->findOrFail($option->id) : $option;
                $oldPath = $path ? $current->image_path : null;
                $current->name = $data['name'];
                if ($path) {
                    $current->image_path = $path;
                    $current->sprite_cell = null;
                }
                if (!$expression) {
                    $current->hex = strtoupper($data['hex']);
                }
                $current->save();

                return $oldPath;
            }, 3);
        } catch (\Throwable $error) {
            $this->removeUnusedImage($path);
            throw $error;
        }
        $this->removeUnusedImage($oldPath);

        return $this->catalog()->with('notice', 'Pilihan avatar disimpan.');
    }

    public function confirmDelete(string $kind, int $id)
    {
        $choices = $this->model($kind)::orderBy('id')->get();
        $option = $choices->find($id);
        abort_unless($option, 404);
        $field = $this->field($kind);
        $used = User::where('is_admin', false)->where(function ($query) use ($field, $option) {
            $query->where($field, $option->id);
            if ($option->is_default) {
                $query->orWhereNull($field);
            }
        })->count();

        return view('admin.avatar-delete', [
            'kind' => $kind, 'option' => $option, 'used' => $used,
            'alternatives' => $choices->except($option->id),
        ]);
    }

    public function delete(Request $request, string $kind, int $id)
    {
        $data = $request->validate(['replacement_id' => ['nullable', 'integer']]);
        $model = $this->model($kind);
        $field = $this->field($kind);
        $path = DB::transaction(function () use ($model, $field, $id, $data) {
            $choices = $model::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $option = $choices->get($id);
            abort_unless($option, 404);
            if ($choices->count() <= 1) {
                throw ValidationException::withMessages(['replacement_id' => 'Pilihan terakhir untuk jenis ini tidak bisa dihapus.']);
            }

            $assigned = User::where($field, $id);
            $replacementId = $data['replacement_id'] ?? null;
            $replacement = $replacementId === null ? null : $choices->get($replacementId);
            if ($replacementId !== null && (!$replacement || $replacement->id === $option->id)) {
                throw ValidationException::withMessages(['replacement_id' => 'Pilih pengganti lain dari jenis yang sama.']);
            }
            if (!$replacement && ($option->is_default || $assigned->exists())) {
                throw ValidationException::withMessages(['replacement_id' => 'Pilihan ini masih dipakai atau menjadi bawaan. Pilih pengganti.']);
            }
            if ($replacement) {
                $assigned->update([$field => $replacement->id]);
                if ($option->is_default) {
                    $replacement->update(['is_default' => true]);
                }
            }
            $option->delete();

            return $option instanceof AvatarExpression ? $option->image_path : null;
        }, 3);
        $this->removeUnusedImage($path);

        return $this->catalog()->with('notice', 'Pilihan avatar dihapus.');
    }

    private function model(string $kind): string
    {
        return $kind === 'expression' ? AvatarExpression::class : AvatarColor::class;
    }

    private function field(string $kind): string
    {
        return $kind === 'expression' ? 'avatar_expression_id' : 'avatar_color_id';
    }

    private function catalog()
    {
        return redirect()->route('admin', ['tab' => 'avatars']);
    }

    private function removeUnusedImage(?string $path): void
    {
        if ($path && !AvatarExpression::where('image_path', $path)->exists()) {
            Storage::disk('local')->delete($path);
        }
    }

    private function supportsTransparency(string $bytes): bool
    {
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n") && strlen($bytes) > 25) {
            if (in_array(ord($bytes[25]), [4, 6], true)) {
                return true;
            }
            for ($offset = 8, $length = strlen($bytes); $offset + 12 <= $length;) {
                $size = unpack('N', substr($bytes, $offset, 4))[1];
                $type = substr($bytes, $offset + 4, 4);
                if ($type === 'tRNS') {
                    return true;
                }
                if ($type === 'IDAT' || $size > $length - $offset - 12) {
                    break;
                }
                $offset += $size + 12;
            }

            return false;
        }
        if (strlen($bytes) < 25 || substr($bytes, 8, 4) !== 'WEBP') {
            return false;
        }

        // Extended and lossless WebP encode alpha in different header fields.
        return match (substr($bytes, 12, 4)) {
            'VP8X' => (ord($bytes[20]) & 0x10) !== 0,
            'VP8L' => (ord($bytes[24]) & 0x10) !== 0,
            default => false,
        };
    }
}
