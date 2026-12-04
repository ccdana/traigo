<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Services\Media\LocalImageStorage;
use App\Services\Media\WebpImage;
use App\Support\FileLinks;
use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageStorageTest extends TestCase
{
    #[Test]
    public function las_imagenes_publicas_y_privadas_se_convierten_realmente_a_webp(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        foreach (['jpg', 'png', 'webp'] as $extension) {
            $upload = UploadedFile::fake()->image('foto.'.$extension, 60, 90);
            $public = (new LocalImageStorage)->store($upload, 'productos/1', 'producto');
            $private = PrivateFiles::put($upload, 'comprobantes/1', 'comprobante');

            foreach (['public' => substr($public['public_id'], 6), 'local' => $private] as $disk => $path) {
                $this->assertStringEndsWith('.webp', $path);
                $info = getimagesizefromstring(Storage::disk($disk)->get($path));
                $this->assertSame('image/webp', $info['mime']);
                $this->assertSame([60, 90], [$info[0], $info[1]]);
            }
        }
    }

    #[Test]
    public function el_enlace_privado_evade_la_carpeta_publica_y_exige_firma_vigente(): void
    {
        // No se falsea el disco: se prueba la generación real del enlace firmado.
        $path = PrivateFiles::put(UploadedFile::fake()->image('pago.png'), 'testing', 'comprobante');
        $legacyPath = 'testing/'.uniqid('anterior-', true).'.jpg';
        Storage::disk('local')->put($legacyPath, UploadedFile::fake()->image('anterior.jpg')->getContent());

        try {
            $url = FileLinks::temporary($path);
            $this->assertStringStartsWith('/archivos-privados/', parse_url($url, PHP_URL_PATH));
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->get(FileLinks::temporary($legacyPath))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->get(strtok($url, '?'))->assertForbidden();
            $this->get($url.'alterado')->assertForbidden();

            $this->travel(config('traigo.file_link_minutes') + 1)->minutes();
            $this->get($url)->assertForbidden();
        } finally {
            Storage::disk('local')->delete([$path, $legacyPath]);
        }
    }

    #[Test]
    public function los_pdf_se_conservan_como_documentos(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('pago.pdf', "%PDF-1.4\n%%EOF");
        $path = PrivateFiles::put($file, 'comprobantes/1', 'comprobante');

        $this->assertStringEndsWith('.pdf', $path);
        $this->assertSame($file->getContent(), Storage::disk('local')->get($path));
    }

    #[Test]
    public function una_imagen_ilegible_no_se_guarda_con_extension_webp(): void
    {
        $this->expectException(ApiException::class);
        WebpImage::encode(UploadedFile::fake()->createWithContent('foto.jpg', 'imagen ilegible'));
    }
}
