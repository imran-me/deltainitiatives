<?php

namespace Modules\IdeaPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A credited author of an idea (co-authors supported). talent_id links to
 * Modules\Talent\Models\Talent when that module is installed.
 */
class IdeaAuthor extends Model
{
    protected $fillable = ['idea_submission_id', 'talent_id', 'name', 'email', 'role', 'share', 'sort_order'];

    protected function casts(): array
    {
        return ['share' => 'integer', 'talent_id' => 'integer'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(IdeaSubmission::class, 'idea_submission_id');
    }

    /** Requires the Talent module (WP5). */
    public function talent(): BelongsTo
    {
        return $this->belongsTo('Modules\Talent\Models\Talent', 'talent_id');
    }
}
