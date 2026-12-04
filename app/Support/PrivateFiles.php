<?php

namespace App\Support;

use App\Exceptions\ApiException;
use App\Services\Media\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Guarda las fotos que sube el equipo (ver {@see FileLinks}). */
final class PrivateFiles
{
    /**
     * @param  string  $name  lo que se ve en la app; se le agrega una parte al
     *                        azar para que no se pueda adivinar
     * @return string la ruta guardada
     */
    public static function put(UploadedFile $file, string $folder, string $name): string
    {
        $isImage = str_starts_with($file->getMimeType() ?? '', 'image/');
        $filename = $isImage ? ImageFilename::stem($name).'.webp' : ImageFilename::withExtension($file, $name);
        $path = $folder.'/'.$filename;
        $saved = $isImage
            ? Storage::disk(FileLinks::DISK)->put($path, WebpImage::encode($file))
            : Storage::disk(FileLinks::DISK)->putFileAs($folder, $file, $filename);

        if (! $saved) {
            throw new ApiException(500, 'No pudimos guardar el archivo. Intenta de nuevo.');
        }

        return $path;
    }

    public static function forget(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(FileLinks::DISK)->delete($path);
        }
    }
}
