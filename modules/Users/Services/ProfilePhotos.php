<?php

namespace Modules\Users\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Support\SafeImage;
use Modules\Users\Models\User;

/**
 * A person's two photos, which are never mixed:
 *  - staff photo: private, only for signed-in staff (default disk, admin.directory.photo);
 *  - public photo: chosen by the person for the public feed (local disk, feed.photo).
 */
class ProfilePhotos
{
    public function staff(User $user, ?UploadedFile $photo, bool $remove = false): void
    {
        $this->change($user, 'photo_path', null, $photo ? fn () => SafeImage::store($photo, 'workspace/photos', 512, true)['path'] : null, $remove);
    }

    public function public(User $user, ?UploadedFile $photo, bool $remove = false): void
    {
        $this->change($user, 'public_photo_path', 'local', $photo ? fn () => SafeImage::store($photo, 'feed-people/'.$user->id, 400, true, 'local')['path'] : null, $remove);
    }

    protected function change(User $user, string $column, ?string $disk, ?\Closure $store, bool $remove): void
    {
        if (! $store && ! $remove) {
            return;
        }

        $old = $user->{$column};
        $user->forceFill([$column => $store ? $store() : null])->save();

        // The old file goes only after the new one is safely saved.
        if ($old) {
            Storage::disk($disk)->delete($old);
        }
    }
}
