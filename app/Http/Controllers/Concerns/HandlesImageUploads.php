<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Saves uploaded images under public/{dir}, like the existing logo uploads (public/upload/logo). */
trait HandlesImageUploads
{
    protected function storeImage(?UploadedFile $file, string $dir, ?string $old = null): ?string
    {
        if (!$file) {
            return $old;
        }

        $path = public_path($dir);
        if (!is_dir($path)) {
            mkdir($path, 0775, true);
        }

        $name = Str::random(12) . '_' . now()->format('YmdHis') . '.' . strtolower($file->extension() ?: 'jpg');
        $file->move($path, $name);

        $this->deleteImage($dir, $old);

        return $name;
    }

    protected function deleteImage(string $dir, ?string $name): void
    {
        if ($name && basename($name) === $name && is_file(public_path($dir . '/' . $name))) {
            @unlink(public_path($dir . '/' . $name));
        }
    }
}
