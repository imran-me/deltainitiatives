<?php

namespace Modules\Talent\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Support\Field;
use Modules\Admin\Support\Resource;
use Modules\Talent\Models\Engagement;

/**
 * Engagements (admin only, v1). Delivered engagements list under
 * "Services delivered" on each linked talent's public profile.
 */
class EngagementResource extends Resource
{
    public static string $model = Engagement::class;
    public static string $slug = 'engagements';
    public static string $label = 'Engagements';
    public static string $singular = 'Engagement';
    public static ?string $description = 'Client work delivered by Delta talent. Delivered ones show on the linked talent profiles.';
    public static string $icon = 'briefcase';
    public static string $group = 'Talent';
    public static string $permission = 'content.manage';
    public static int $navOrder = 21;

    public function fields(): array
    {
        return [
            Field::text('title')->required()->maxLength(160)->help('Shown publicly on talent profiles once delivered. No client names without permission.'),
            Field::select('status')->options(Engagement::STATUSES)->required(),
            Field::number('service_request_id')->label('Hire request ID (optional)'),
            Field::date('start_date'),
            Field::date('end_date'),
            Field::text('talent_slugs')->label('Talent (slugs)')->help('Comma separated talent slugs.'),
        ];
    }

    public function indexFields(): array
    {
        return [
            Field::text('title'),
            Field::select('status')->options(Engagement::STATUSES),
            Field::date('end_date'),
        ];
    }

    public function applyDefaultSort(Builder $query): Builder
    {
        return $query->latest('id');
    }
}
