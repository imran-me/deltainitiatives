<?php

namespace Modules\CMS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Concerns\HasDemoFlag;
use Modules\Core\Concerns\Publishable;

class TeamMember extends Model
{
    use \Modules\CMS\Support\HasBanglaFields;

    use HasDemoFlag, Publishable;

    public const GROUPS = ['team' => 'Team', 'advisor' => 'Advisory Board'];

    protected $fillable = ['name', 'role', 'group', 'bio', 'photo_path', 'name_bn', 'role_bn', 'bio_bn', 'linkedin_url', 'github_url', 'facebook_url', 'portfolio_url', 'sort_order', 'is_published', 'is_demo'];

    protected static function booted(): void
    {
        // Note: a "deleting" listener that returns false cancels the delete, so never return a value here.
        static::deleting(function (self $member): void {
            if ($member->photo_path) {
                Storage::disk('public')->delete($member->photo_path);
            }
        });
    }

    /** A wider version for the founder's big card ("name-wide.webp" beside "name.webp"), or the normal photo. */
    public function widePhotoUrl(): ?string
    {
        $wide = preg_replace('/\.webp$/', '-wide.webp', (string) $this->photo_path);

        return $wide !== $this->photo_path && str_starts_with($wide, 'images/') && is_file(public_path($wide))
            ? asset($wide).'?v='.filemtime(public_path($wide))
            : $this->photoUrl();
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        if (str_starts_with($this->photo_path, 'images/')) {
            $file = public_path($this->photo_path);

            return asset($this->photo_path).(is_file($file) ? '?v='.filemtime($file) : '');
        }

        return Storage::disk('public')->url($this->photo_path);
    }
}
