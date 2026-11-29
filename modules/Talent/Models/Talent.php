<?php

namespace Modules\Talent\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\IdeaPortal\Models\IdeaAuthor;

/**
 * A Delta talent profile. Public only when is_public, verified_at AND photo_consent_at
 * are all set. email and rate_band are private (admin only, never rendered publicly).
 */
class Talent extends Model
{
    protected $table = 'talents';

    public const AVAILABILITY = ['project' => 'Project', 'monthly' => 'Monthly', 'busy' => 'Busy'];

    /** Below this many visible talents, public grids and strips hide. */
    public const MIN_PUBLIC = 4;

    protected $fillable = [
        'user_id', 'slug', 'name_en', 'name_bn', 'discipline', 'university', 'bio_en', 'bio_bn',
        'skills', 'portfolio', 'availability', 'verified_at', 'photo', 'photo_consent_at',
        'rate_band', 'is_public', 'email', 'join_application_id',
    ];

    protected $hidden = ['email', 'rate_band'];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'portfolio' => 'array',
            'verified_at' => 'datetime',
            'photo_consent_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $talent): void {
            if (blank($talent->slug)) {
                $talent->slug = static::uniqueSlug((string) $talent->name_en);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'talent';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_public', true)->whereNotNull('verified_at')->whereNotNull('photo_consent_at');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_public && $this->verified_at !== null && $this->photo_consent_at !== null;
    }

    public function displayName(): string
    {
        return (app()->getLocale() === 'bn' ? $this->name_bn : null) ?: (string) $this->name_en;
    }

    public function displayBio(): ?string
    {
        return (app()->getLocale() === 'bn' ? $this->bio_bn : null) ?: $this->bio_en;
    }

    public function engagements(): BelongsToMany
    {
        return $this->belongsToMany(Engagement::class)->withPivot('role');
    }

    public function ideaCredits(): HasMany
    {
        return $this->hasMany(IdeaAuthor::class, 'talent_id');
    }

    /** Admin edits skills as "a, b, c". */
    public function getSkillsTextAttribute(): string
    {
        return implode(', ', $this->skills ?? []);
    }

    public function setSkillsTextAttribute(?string $value): void
    {
        $this->skills = static::parseSkills((string) $value);
    }

    /** Admin edits portfolio one per line: "Title | https://url" or a bare URL. */
    public function getPortfolioTextAttribute(): string
    {
        return collect($this->portfolio ?? [])
            ->map(fn ($p) => trim(($p['title'] ?? '').' | '.($p['url'] ?? ''), ' |'))
            ->implode("\n");
    }

    public function setPortfolioTextAttribute(?string $value): void
    {
        $this->portfolio = static::parsePortfolio((string) $value);
    }

    /** @return array<int, string> */
    public static function parseSkills(string $value): array
    {
        return collect(preg_split('/[,،\n]+/u', $value))
            ->map(fn ($s) => trim($s))->filter()->unique()->take(20)->values()->all();
    }

    /** @return array<int, array{title: string, url: string}> */
    public static function parsePortfolio(string $value): array
    {
        return collect(preg_split('/\r?\n/', $value))
            ->map(fn ($line) => trim($line))->filter()
            ->map(function ($line) {
                [$title, $url] = str_contains($line, '|') ? array_map('trim', explode('|', $line, 2)) : ['', $line];

                return filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)
                    ? ['title' => $title ?: (string) (parse_url($url, PHP_URL_HOST) ?: $url), 'url' => $url]
                    : null;
            })->filter()->take(12)->values()->all();
    }
}
