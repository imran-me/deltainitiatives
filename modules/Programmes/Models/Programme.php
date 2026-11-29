<?php

namespace Modules\Programmes\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Concerns\Publishable;

/**
 * A programme type: Delta Challenge, Hackathon, Dialogue, Fellows, Talks, Demo Day.
 */
class Programme extends Model
{
    use Publishable;

    protected $fillable = ['name', 'slug', 'tagline', 'summary', 'body', 'icon', 'cadence', 'sort_order', 'is_published',
        'type', 'problem_en', 'problem_bn', 'problem_owner_partner_id', 'outcome_en', 'outcome_bn', 'status', 'scoring'];

    public const TYPES = ['programme' => 'Programme', 'hackathon' => 'Hackathon'];

    public const STATUSES = ['draft' => 'Draft', 'announced' => 'Announced', 'open' => 'Open', 'judging' => 'Judging', 'closed' => 'Closed'];

    protected function casts(): array
    {
        return ['scoring' => 'array'];
    }

    public function scopeHackathons(Builder $query): Builder
    {
        return $query->where('type', 'hackathon')->where('status', '!=', 'draft');
    }

    /** Problem owner, returned only when the partner has signed. */
    public function problemOwner(): BelongsTo
    {
        return $this->belongsTo(\Modules\CMS\Models\Partner::class, 'problem_owner_partner_id')->whereNotNull('signed_at');
    }

    public function problem(?string $locale = null): ?string
    {
        return (($locale ?? app()->getLocale()) === 'bn' ? $this->problem_bn : null) ?: $this->problem_en;
    }

    public function outcome(?string $locale = null): ?string
    {
        return (($locale ?? app()->getLocale()) === 'bn' ? $this->outcome_bn : null) ?: $this->outcome_en;
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** @return array<int, string> id => name, for admin selects */
    public static function options(): array
    {
        return static::query()->ordered()->pluck('name', 'id')->all();
    }
}
