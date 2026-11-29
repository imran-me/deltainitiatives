<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CMS\Models\Partner;
use Modules\IdeaPortal\Models\IdeaSubmission;

/**
 * A real piece of proof for /impact: an idea or project and what it achieved.
 * Seeded with EON only; never add invented case studies.
 */
class CaseStudy extends Model
{
    protected $fillable = ['slug', 'title_en', 'title_bn', 'idea_submission_id', 'partner_id', 'stage',
        'summary_en', 'summary_bn', 'outcome_en', 'outcome_bn', 'evidence', 'cover_path',
        'started_on', 'outcome_on', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['evidence' => 'array', 'started_on' => 'date', 'outcome_on' => 'date', 'is_published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function idea(): BelongsTo
    {
        return $this->belongsTo(IdeaSubmission::class, 'idea_submission_id');
    }

    /** Only a signed partner is ever returned. */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->whereNotNull('signed_at');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function title(?string $locale = null): string
    {
        return $this->localized('title', $locale) ?? '';
    }

    public function summary(?string $locale = null): ?string
    {
        return $this->localized('summary', $locale);
    }

    public function outcome(?string $locale = null): ?string
    {
        return $this->localized('outcome', $locale);
    }

    protected function localized(string $field, ?string $locale): ?string
    {
        $locale = $locale ?? app()->getLocale();

        return ($locale === 'bn' ? $this->{$field.'_bn'} : null) ?: $this->{$field.'_en'};
    }
}
