<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequest extends Model
{
    /** Legacy slugs kept for old rows; new requests use service_id (CMS Service). */
    public const SERVICES = [
        'tech-support' => 'Tech Support',
        'business-systems' => 'Business Systems & ERP',
        'custom-software' => 'Custom Software',
        'prototypes' => 'Prototypes & MVPs',
        'brand' => 'Brand Building',
        'expert-network' => 'Delta Expert Network',
    ];

    public const ENGAGEMENT_TYPES = ['project' => 'Fixed project', 'monthly' => 'Monthly', 'long_term' => 'Long term'];

    // OWNER: confirm budget band ranges (spec section 11, item 7).
    public const BUDGET_BANDS = ['on_request' => 'On request', 'under_1l' => 'Under ৳1 lakh', '1l_5l' => '৳1-5 lakh', 'over_5l' => 'Over ৳5 lakh'];

    public const SOURCES = ['site' => 'Website', 'fiverr' => 'Fiverr', 'upwork' => 'Upwork'];

    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'proposal_sent' => 'Proposal sent', 'closed' => 'Closed'];

    protected $fillable = ['service', 'name', 'organization', 'email', 'phone', 'budget', 'message', 'status', 'ip_address',
        'service_id', 'engagement_type', 'budget_band', 'timeline', 'talent_id', 'source'];

    public function serviceLine(): BelongsTo
    {
        return $this->belongsTo(\Modules\CMS\Models\Service::class, 'service_id');
    }
}
