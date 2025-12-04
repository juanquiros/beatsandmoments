<?php

namespace App\Service;

use Imagine\Exception\RuntimeException;
use Imagine\Gd\Imagine;
use Imagine\Image\ImageInterface;

class ImageOptimizer
{
    public function optimize(string $path, int $maxWidth = 1920, int $maxHeight = 1080, int $quality = 82): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        try {
            $imagine = new Imagine();
            $image = $imagine->open($path);
            $size = $image->getSize();

            $ratio = min($maxWidth / $size->getWidth(), $maxHeight / $size->getHeight(), 1);
            if ($ratio < 1) {
                $image = $image->resize($size->scale($ratio));
            }

            $image->strip();

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $options = [];

            if (in_array($extension, ['jpg', 'jpeg', 'webp'], true)) {
                $options['jpeg_quality'] = $quality;
                $options['webp_quality'] = $quality;
                $options['flatten'] = true;
            } elseif ($extension === 'png') {
                $options['png_compression_level'] = 9;

                // Ensure filters are integers accepted by GD; avoid passing string constants
                // that cause bitwise operations to fail inside Imagine's option normalizer.
                if (defined('PNG_ALL_FILTERS')) {
                    $options['filters'] = PNG_ALL_FILTERS;
                }
            }

            $image->save($path, $options);
        } catch (RuntimeException) {
            // If optimization fails, keep the original upload without blocking the request.
            return;
        }
    }
}
