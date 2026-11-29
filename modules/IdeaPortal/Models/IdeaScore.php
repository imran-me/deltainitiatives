<?php

namespace Modules\IdeaPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Users\Models\User;

/**
 * One reviewer's rubric scores for one idea (updatable; one row per reviewer).
 */
class IdeaScore extends Model
{
    /** Real-Problem Test: five questions, 0-20 points each. Wow factor scores 0 and has no column. */
    public const CRITERIA = [
        'real_problem' => 'Is the problem real and frequent?',
        'who_pays' => 'Who pays or benefits?',
        'buildable' => 'Can it be built with what exists today?',
        'implementer' => 'Who implements it?',
        'change' => 'What changes if it works?',
    ];

    public const CRITERION_MAX = 20;

    protected $fillable = ['idea_submission_id', 'user_id', 'scores', 'average', 'comment',
        'real_problem', 'who_pays', 'buildable', 'implementer', 'change', 'total'];

    protected static function booted(): void
    {
        static::saving(function (self $score): void {
            $values = [];
            foreach (array_keys(self::CRITERIA) as $c) {
                if ($score->{$c} !== null) {
                    $score->{$c} = max(0, min(self::CRITERION_MAX, (int) $score->{$c}));
                    $values[] = $score->{$c};
                }
            }
            $score->total = count($values) === count(self::CRITERIA) ? array_sum($values) : null;
        });
    }

    protected function casts(): array
    {
        return ['scores' => 'array', 'average' => 'decimal:2'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(IdeaSubmission::class, 'idea_submission_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(['name' => 'Former reviewer']);
    }

    /**
     * Weighted average of 1–5 scores using the rubric weights.
     *
     * @param  array<string, int|string>  $scores
     */
    public static function weightedAverage(array $scores): float
    {
        $total = 0;
        $weights = 0;

        foreach (config('ideaportal.rubric') as $key => $criterion) {
            if (! isset($scores[$key])) {
                continue;
            }
            $weight = (float) ($criterion['weight'] ?? 1);
            $total += (int) $scores[$key] * $weight;
            $weights += $weight;
        }

        return $weights > 0 ? round($total / $weights, 2) : 0.0;
    }
}
