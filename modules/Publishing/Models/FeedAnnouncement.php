<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** A short announcement beside the feed. It shows only in a language it is written in. */
class FeedAnnouncement extends Model
{
    protected $fillable = ['title', 'title_bn', 'body', 'body_bn', 'link_url', 'link_label', 'link_label_bn',
        'starts_at', 'ends_at', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public static function current(string $locale, int $limit = 4): Collection
    {
        $title = $locale === 'bn' ? 'title_bn' : 'title';

        return self::query()->where('is_published', true)
            ->whereNotNull($title)->where($title, '<>', '')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort_order')->orderByDesc('id')->limit($limit)->get();
    }

    public function text(string $column): ?string
    {
        $value = trim((string) $this->getAttribute($column.(app()->getLocale() === 'bn' ? '_bn' : '')));

        return $value !== '' ? $value : null;
    }

    /** A page on this site (/impact/eon) or an https address; anything else is not linked. */
    public function href(): ?string
    {
        $url = trim((string) $this->link_url);

        return match (true) {
            (bool) preg_match('#^/(?![/\\\\])#', $url) => url($url),
            str_starts_with(strtolower($url), 'https://') => $url,
            default => null,
        };
    }
}
