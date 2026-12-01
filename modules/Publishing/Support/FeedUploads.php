<?php

namespace Modules\Publishing\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Users\Models\User;

/**
 * Photos and videos for the feed. Everything is on the private disk and served by a route that
 * checks the post, so nothing is public before approval. Photos are redrawn, which removes
 * hidden data such as the GPS position. Videos arrive in small pieces, so they don't depend on
 * the server's upload limit.
 */
class FeedUploads
{
    public const MAX_VIDEO = 60 * 1024 * 1024;

    public const MAX_PIECE = 1024 * 1024;

    public const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    protected const MAX_PIXELS = 24_000_000;

    /** @return array{type: string, path: string, mime: string, width: int, height: int} */
    public function image(UploadedFile $file, string $folder, int $max = 2048, bool $square = false): array
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $size = @getimagesizefromstring($bytes);

        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            $this->fail('images', 'That photo is too large or could not be read. Please use a smaller JPG, PNG or WebP.');
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            $this->fail('images', 'That photo could not be read. Please use a JPG, PNG or WebP.');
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
        Storage::disk('local')->put($path, $out);

        return ['type' => 'image', 'path' => $path, 'mime' => $webp ? 'image/webp' : 'image/jpeg', 'width' => $dw, 'height' => $dh];
    }

    /** Adds the next piece of a video and returns how much has arrived. */
    public function piece(User $user, string $token, int $offset, UploadedFile $piece): int
    {
        $disk = Storage::disk('local');
        $path = $this->partPath($user, $token);
        $disk->makeDirectory(dirname($path));

        if (! $disk->exists($path) && count($disk->files(dirname($path))) >= 3) {
            $this->fail('piece', 'Finish or remove your other videos first.');
        }

        $handle = fopen($disk->path($path), 'c+b');
        flock($handle, LOCK_EX);

        try {
            $have = (int) fstat($handle)['size'];

            if ($offset !== $have) {
                return $have; // a repeated or out-of-order piece: the browser continues from here
            }

            if ($have + $piece->getSize() > self::MAX_VIDEO) {
                $this->fail('piece', 'Videos can be up to '.intdiv(self::MAX_VIDEO, 1024 * 1024).' MB.');
            }

            fseek($handle, 0, SEEK_END);
            fwrite($handle, (string) file_get_contents($piece->getRealPath()));
            fflush($handle);

            return (int) fstat($handle)['size'];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @return array{type: string, path: string, mime: string} */
    public function video(User $user, string $token, int $size, string $folder): array
    {
        $disk = Storage::disk('local');
        $part = $this->partPath($user, $token);

        if (! $disk->exists($part) || $disk->size($part) !== $size) {
            $this->fail('video', 'The video did not finish uploading. Please add it again.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($disk->path($part));
        if (! isset(self::VIDEO_TYPES[$mime])) {
            $disk->delete($part);
            $this->fail('video', 'Please use an MP4 or WebM video.');
        }

        $path = $folder.'/'.Str::uuid().'.'.self::VIDEO_TYPES[$mime];
        $disk->makeDirectory($folder);
        $disk->move($part, $path);

        return ['type' => 'video', 'path' => $path, 'mime' => $mime];
    }

    public function discard(User $user, string $token): void
    {
        Storage::disk('local')->delete($this->partPath($user, $token));
    }

    /** Removes unfinished videos that are more than a day old. */
    public static function prune(): int
    {
        $disk = Storage::disk('local');
        $old = array_filter($disk->allFiles('feed-uploads'), fn ($f) => $disk->lastModified($f) < now()->subDay()->getTimestamp());
        $disk->delete($old);

        return count($old);
    }

    protected function partPath(User $user, string $token): string
    {
        abort_unless(Str::isUuid($token), 422);

        return 'feed-uploads/'.$user->id.'/'.strtolower($token).'.part';
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
