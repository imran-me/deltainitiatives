<?php

namespace Modules\IdeaPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Concerns\HasDemoFlag;
use Modules\IdeaPortal\Services\IdeaIdGenerator;

/**
 * One idea submitted through the Idea Portal.
 *
 * The record is evidence: submitted_at, fingerprint and fingerprint_payload are
 * written once and never edited. Dates use microsecond precision so the
 * fingerprint payload can be rebuilt exactly from the database.
 */
class IdeaSubmission extends Model
{
    use HasDemoFlag;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'code', 'uuid', 'status', 'title', 'summary', 'focus_area_slug', 'focus_area_name',
        'lead_name', 'lead_email', 'lead_phone', 'institution', 'team_name', 'team_size', 'team_members',
        'answers', 'locale', 'agreement_version', 'consented_at', 'submitted_at',
        'fingerprint', 'fingerprint_payload', 'ip_address', 'user_agent', 'is_demo',
        // WP2: Real-Problem Test fields + public stage
        'public_code', 'stage', 'problem_owner', 'evidence', 'who_pays', 'implementer', 'cost_to_try',
        'sector', 'sdg_tags', 'consent_to_publish',
    ];

    /** Public stage ladder (separate from the internal review "status"). */
    public const STAGES = [
        'submitted' => 'Submitted',
        'screened' => 'Screened',
        'showcased' => 'Showcased',
        'pitched' => 'Pitched',
        'in_talks' => 'In talks',
        'piloting' => 'Piloting',
        'implemented' => 'Implemented',
        'declined' => 'Declined',
    ];

    /** Stages that may appear publicly (with consent_to_publish). */
    public const PUBLIC_STAGES = ['screened', 'showcased', 'pitched', 'in_talks', 'piloting', 'implemented'];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'team_size' => 'integer',
            'consented_at' => 'datetime',
            'submitted_at' => 'datetime',
            'receipt_sent_at' => 'datetime',
            'team_notified_at' => 'datetime',
            'average_score' => 'decimal:2',
            'scores_count' => 'integer',
            'sdg_tags' => 'array',
            'consent_to_publish' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $idea) {
            $idea->uuid ??= (string) Str::uuid();
            $idea->status ??= 'received';
            $idea->stage ??= 'submitted';
            // public_code (DI-YYYY-NNNN) is permanent: the existing Idea ID, or a fresh one.
            $idea->code ??= app(IdeaIdGenerator::class)->next();
            $idea->public_code ??= $idea->code;
        });

        // Never let public_code change once written.
        static::updating(function (self $idea): void {
            if ($idea->isDirty('public_code') && $idea->getOriginal('public_code') !== null) {
                $idea->public_code = $idea->getOriginal('public_code');
            }
        });

        // Remove private uploads with the record (e.g. when sample content is purged).
        // Must not return a value: returning false from "deleting" cancels the delete.
        static::deleting(function (self $idea): void {
            Storage::disk('local')->deleteDirectory('ideas/'.$idea->code);
        });
    }

    public function files(): HasMany
    {
        return $this->hasMany(IdeaFile::class)->orderBy('id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(IdeaScore::class)->orderByDesc('updated_at');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(IdeaStatusChange::class)->orderByDesc('id');
    }

    public function authors(): HasMany
    {
        return $this->hasMany(IdeaAuthor::class)->orderBy('sort_order')->orderBy('id');
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(Outcome::class)->orderByDesc('date');
    }

    /** Consented and at a public stage. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('consent_to_publish', true)->whereIn('stage', self::PUBLIC_STAGES);
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage] ?? Str::headline((string) $this->stage);
    }

    public function sectorLabel(?string $locale = null): ?string
    {
        if (! $this->sector) {
            return null;
        }
        $locale = $locale ?? app()->getLocale();

        return config("core.taxonomy.sectors.{$this->sector}.{$locale}")
            ?? config("core.taxonomy.sectors.{$this->sector}.en", Str::headline($this->sector));
    }

    public function answer(string $key): ?string
    {
        $value = $this->answers[$key] ?? null;

        return $value === null ? null : (string) $value;
    }

    public function statusLabel(): string
    {
        return config("ideaportal.statuses.{$this->status}.label", Str::headline((string) $this->status));
    }

    public function statusTone(): string
    {
        return config("ideaportal.statuses.{$this->status}.tone", 'slate');
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return collect(config('ideaportal.statuses'))->map(fn ($s) => $s['label'])->all();
    }

    /** Recalculate the cached average across all reviewers' scores. */
    public function refreshScoreSummary(): void
    {
        $averages = $this->scores()->pluck('average');

        $this->forceFill([
            'average_score' => $averages->isEmpty() ? null : round((float) $averages->avg(), 2),
            'scores_count' => $averages->count(),
        ])->save();
    }
}
