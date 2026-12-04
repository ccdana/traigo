<?php

namespace App\Services\Media;

use App\Exceptions\ApiException;
use Illuminate\Http\UploadedFile;

/** Conversión real y sin pérdidas: conserva el texto, el QR y la transparencia. */
final class WebpImage
{
    public static function encode(UploadedFile $file): string
    {
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ApiException::invalid('No pudimos leer la imagen. Elige otra foto.');
        }

        $stream = fopen('php://temp', 'w+b');

        try {
            imagepalettetotruecolor($image);
            imagesavealpha($image, true);

            if (! imagewebp($image, $stream, IMG_WEBP_LOSSLESS)) {
                throw new ApiException(500, 'No pudimos convertir la imagen. Intenta de nuevo.');
            }

            rewind($stream);
            $contents = stream_get_contents($stream);

            if ($contents === false || $contents === '') {
                throw new ApiException(500, 'No pudimos convertir la imagen. Intenta de nuevo.');
            }

            return $contents;
        } finally {
            fclose($stream);
            imagedestroy($image);
        }
    }
}
