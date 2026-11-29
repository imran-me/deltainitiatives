<?php

namespace Modules\CMS\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A Delta Build service line (/services/{slug}). Delivered by Delta talent, managed by Delta.
 */
class Service extends Model
{
    public const ENGAGEMENT_TYPES = [
        'project' => 'Fixed project',
        'monthly' => 'Monthly retainer',
        'research' => 'Research assistantship',
    ];

    protected $fillable = ['slug', 'title_en', 'title_bn', 'outcome_en', 'outcome_bn', 'deliverables',
        'engagement_types', 'icon', 'order', 'is_published'];

    protected function casts(): array
    {
        return ['deliverables' => 'array', 'engagement_types' => 'array', 'is_published' => 'boolean', 'order' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('order')->orderBy('id');
    }

    public function title(?string $locale = null): string
    {
        return (($locale ?? app()->getLocale()) === 'bn' ? $this->title_bn : null) ?: $this->title_en;
    }

    public function outcome(?string $locale = null): string
    {
        return (($locale ?? app()->getLocale()) === 'bn' ? $this->outcome_bn : null) ?: $this->outcome_en;
    }

    /** @return array<int, string> */
    public function deliverableList(?string $locale = null): array
    {
        $d = $this->deliverables ?? [];
        $locale = $locale ?? app()->getLocale();

        return array_values($d[$locale] ?? $d['en'] ?? []);
    }

    /** @return array<string, string> key => label */
    public function engagementOptions(): array
    {
        return collect($this->engagement_types ?? [])
            ->mapWithKeys(fn ($k) => [$k => self::ENGAGEMENT_TYPES[$k] ?? $k])->all();
    }
}
