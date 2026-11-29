<?php

namespace Modules\Talent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Publishing\Models\ServiceRequest;

/**
 * A piece of client work (admin only in v1). Delivered engagements feed the
 * "services delivered" list on a talent profile.
 */
class Engagement extends Model
{
    public const STATUSES = ['proposed' => 'Proposed', 'active' => 'Active', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

    protected $fillable = ['service_request_id', 'title', 'status', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    /** @var array<int, string>|null Slugs set from the admin form, synced after save. */
    protected ?array $pendingTalentSlugs = null;

    protected static function booted(): void
    {
        static::saved(function (self $engagement): void {
            if ($engagement->pendingTalentSlugs !== null) {
                $engagement->talents()->sync(Talent::query()->whereIn('slug', $engagement->pendingTalentSlugs)->pluck('id')->all());
                $engagement->pendingTalentSlugs = null;
            }
        });
    }

    public function getTalentSlugsAttribute(): string
    {
        return $this->exists ? $this->talents()->pluck('slug')->implode(', ') : '';
    }

    public function setTalentSlugsAttribute(?string $value): void
    {
        $this->pendingTalentSlugs = Talent::parseSkills((string) $value);
    }

    public function talents(): BelongsToMany
    {
        return $this->belongsToMany(Talent::class)->withPivot('role');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
