<?php

namespace App\Modules\ArtificialIntelligence\Services;

use Illuminate\Validation\ValidationException;

final class AiVisionImage
{
    public function normalize(string $bytes): string
    {
        $info = $bytes !== '' && strlen($bytes) <= 5 * 1024 * 1024
            ? @getimagesizefromstring($bytes)
            : false;

        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] < 80 || $info[1] < 80
            || $info[0] > 4096 || $info[1] > 4096
            || $info[0] * $info[1] > 12000000) {
            throw ValidationException::withMessages(['image' => 'Use a valid JPEG, PNG or WebP image (80-4096 px, maximum 12 megapixels and 5 MB).']);
        }

        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw ValidationException::withMessages(['image' => 'The image could not be decoded.']);
        }

        // Normalize existing phone photographs before discarding metadata.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $temp = fopen('php://temp', 'w+b');
            if ($temp !== false) {
                try {
                    fwrite($temp, $bytes);
                    rewind($temp);
                    $exif = @exif_read_data($temp);
                    $orientation = (int) ($exif['Orientation'] ?? 1);
                    if (in_array($orientation, [2, 4, 5, 7], true)) {
                        imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
                    }
                    $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
                    if ($angle && ($rotated = imagerotate($image, $angle, 0))) {
                        $image = $rotated;
                    }
                } finally {
                    fclose($temp);
                }
            }
        }

        $ratio = min(1, 1600 / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $ratio));
        $height = max(1, (int) round(imagesy($image) * $ratio));
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        try {
            $ok = imagejpeg($canvas, null, 86);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (!$ok || !$output || strlen($output) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => 'Image normalization failed.']);
        }

        return $output;
    }
}
