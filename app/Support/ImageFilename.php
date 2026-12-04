<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class ImageFilename
{
    public static function stem(string $label): string
    {
        $label = substr(Str::slug($label), 0, 80) ?: 'imagen';

        return $label.'-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(6));
    }

    public static function withExtension(UploadedFile $file, string $label): string
    {
        $extension = $file->guessExtension();

        return self::stem($label).'.'.($extension === 'jpeg' ? 'jpg' : $extension);
    }
}
