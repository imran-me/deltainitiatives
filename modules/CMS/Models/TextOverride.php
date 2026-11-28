<?php

namespace Modules\CMS\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\CMS\Support\TextOverrides;

class TextOverride extends Model
{
    public const KINDS = [
        'text' => 'Text', 'title' => 'Page title (SEO)', 'description' => 'Meta description (SEO)',
        'image' => 'Image / icon', 'alt' => 'Image description', 'placeholder' => 'Form placeholder',
    ];

    protected $fillable = ['hash', 'kind', 'locale', 'original', 'replacement', 'page'];

    protected static function booted(): void
    {
        static::saved(fn () => TextOverrides::flush());
        static::deleted(fn () => TextOverrides::flush());
    }

    public function isImage(): bool
    {
        return $this->kind === 'image';
    }
}
