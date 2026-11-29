<?php

namespace Modules\IdeaPortal\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A real, evidenced step an idea reached: pitched to, in talks, pilot, implemented.
 * Drives the home ProofBand and /impact. Only add rows that actually happened.
 */
class Outcome extends Model
{
    protected $table = 'idea_outcomes';

    public const TYPES = [
        'pitched_to' => 'Pitched to',
        'in_talks' => 'In talks with',
        'pilot' => 'Piloting with',
        'implemented' => 'Implemented by',
    ];

    protected $fillable = ['idea_submission_id', 'type', 'counterparty', 'date', 'evidence_url', 'is_public'];

    protected function casts(): array
    {
        return ['date' => 'date', 'is_public' => 'boolean'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(IdeaSubmission::class, 'idea_submission_id');
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? (string) $this->type;
    }
}
