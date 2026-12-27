<?php

namespace App\Service;

use App\Exception\InvalidImageException;
use Imagine\Gd\Imagine;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Única puerta de entrada de archivos a public/uploads.
 *
 * El tipo se decide por el contenido, la extensión sale de una lista fija y lo que se guarda
 * es la imagen regenerada, nunca los bytes recibidos: así no se puede publicar un script.
 */
class ImageUploader
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    /** Evita agotar la memoria con imágenes chicas en disco pero enormes al abrirlas. */
    private const MAX_PIXELS = 40_000_000;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    /**
     * @return string ruta pública de la imagen guardada
     */
    public function upload(UploadedFile $file, string $prefix, int $maxWidth, int $maxHeight, int $quality = 85): string
    {
        if (!$file->isValid()) {
            throw new InvalidImageException('No pudimos recibir la imagen. Puede ser demasiado pesada (máximo 10 MB).');
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new InvalidImageException('La imagen pesa más de 10 MB.');
        }

        $info = @getimagesize($file->getPathname());
        $extension = $info ? (self::EXTENSIONS[$info['mime']] ?? null) : null;
        if ($extension === null) {
            throw new InvalidImageException('El archivo no es una imagen válida. Usá JPG, PNG o WebP.');
        }

        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new InvalidImageException('La imagen tiene demasiada resolución (máximo 40 megapíxeles).');
        }

        $path = sprintf('/uploads/%s-%s.%s', $prefix, bin2hex(random_bytes(12)), $extension);

        try {
            (new Filesystem())->mkdir($this->publicDir . '/uploads');

            $image = (new Imagine())->open($file->getPathname());
            $rotation = $this->rotation($file->getPathname(), $info['mime']);
            if ($rotation % 180 !== 0) {
                [$maxWidth, $maxHeight] = [$maxHeight, $maxWidth];
            }

            $size = $image->getSize();
            $ratio = min($maxWidth / $size->getWidth(), $maxHeight / $size->getHeight(), 1);
            if ($ratio < 1) {
                $image->resize($size->scale($ratio));
            }

            if ($rotation !== 0) {
                $image->rotate($rotation);
            }

            $image->strip()->save($this->publicDir . $path, [
                'jpeg_quality' => $quality,
                'webp_quality' => $quality,
                'png_compression_level' => 9,
            ]);
        } catch (\Throwable $exception) {
            throw new InvalidImageException('No pudimos procesar la imagen. Probá con otro archivo.', 0, $exception);
        }

        return $path;
    }

    /** Los celulares guardan la foto acostada y anotan el giro en los metadatos, que acá se eliminan. */
    private function rotation(string $path, string $mime): int
    {
        if ($mime !== 'image/jpeg' || !\function_exists('exif_read_data')) {
            return 0;
        }

        $exif = @exif_read_data($path);

        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => 90,
            8 => -90,
            default => 0,
        };
    }
}
