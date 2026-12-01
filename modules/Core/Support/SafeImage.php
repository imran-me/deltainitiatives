<?php

namespace Modules\Core\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves a photo someone uploaded by drawing it again. That removes hidden data (such as the GPS
 * position) and anything that is not a picture, and keeps the file small.
 */
class SafeImage
{
    protected const MAX_PIXELS = 24_000_000;

    /**
     * @param  string|null  $disk  null = the site's default (private) disk
     * @return array{type: string, path: string, mime: string, width: int, height: int}
     */
    public static function store(UploadedFile $file, string $folder, int $max = 2048, bool $square = false, ?string $disk = null, string $field = 'photo'): array
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $size = @getimagesizefromstring($bytes);

        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS || ! ($src = @imagecreatefromstring($bytes))) {
            throw ValidationException::withMessages([$field => 'That photo is too large or could not be read. Please use a smaller JPG, PNG or WebP.']);
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        [$sx, $sy, $sw, $sh] = [0, 0, $w, $h];

        if ($square) {
            $sw = $sh = min($w, $h);
            $sx = intdiv($w - $sw, 2);
            $sy = (int) round(($h - $sh) * 0.3); // keep heads
        }

        $scale = min(1, $max / max($sw, $sh));
        [$dw, $dh] = [max(1, (int) round($sw * $scale)), max(1, (int) round($sh * $scale))];
        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);

        ob_start();
        $webp = function_exists('imagewebp') && imagewebp($dst, null, 84);
        $webp || imagejpeg($dst, null, 86);
        $out = (string) ob_get_clean();

        $path = $folder.'/'.Str::uuid().($webp ? '.webp' : '.jpg');
        Storage::disk($disk)->put($path, $out);

        return ['type' => 'image', 'path' => $path, 'mime' => $webp ? 'image/webp' : 'image/jpeg', 'width' => $dw, 'height' => $dh];
    }
}
