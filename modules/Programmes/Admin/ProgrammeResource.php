<?php

namespace Modules\Programmes\Admin;

use Modules\Admin\Support\Field;
use Modules\Admin\Support\Resource;
use Modules\Programmes\Models\Programme;

class ProgrammeResource extends Resource
{
    public static string $model = Programme::class;
    public static string $slug = 'programmes';
    public static string $label = 'Programmes';
    public static string $singular = 'Programme';
    public static ?string $description = 'The programme types shown on Programmes & Events: Delta Challenge, Hackathon, Dialogue, Fellows, Talks and Demo Day.';
    public static string $icon = 'presentation';
    public static string $group = 'Programmes';
    public static string $permission = 'programmes.manage';
    public static int $navOrder = 10;

    public function fields(): array
    {
        return [
            Field::text('name')->required()->half()->onIndex(),
            Field::text('slug')->required()->unique()->half()->rules(['alpha_dash'])->help('Used as the anchor, e.g. /programmes#hackathon'),
            Field::text('tagline')->half()->onIndex(),
            Field::text('cadence')->maxLength(60)->half()->onIndex()->help('e.g. “Annual”, “Monthly”'),
            Field::icon('icon')->required()->half(),
            Field::number('sort_order')->default(0)->half(),
            Field::textarea('summary')->required()->rows(3)->maxLength(600),
            Field::markdown('body')->label('How it works (optional)')->rows(8),
            Field::boolean('is_published')->label('Published')->default(true)->onIndex(),

            // Hackathon challenge (shown on /hackathons when type = hackathon and status is not draft).
            Field::select('type')->options(Programme::TYPES)->default('programme')->required()->half()->onIndex()->section('Hackathon challenge'),
            Field::select('status')->options(Programme::STATUSES)->default('draft')->required()->half()->onIndex()->section('Hackathon challenge')
                ->help('Draft challenges never show publicly.'),
            Field::textarea('problem_en')->label('Problem (English)')->rows(4)->section('Hackathon challenge'),
            Field::textarea('problem_bn')->label('Problem (Bangla)')->rows(4)->section('Hackathon challenge'),
            Field::textarea('outcome_en')->label('Expected outcome (English)')->rows(3)->section('Hackathon challenge'),
            Field::textarea('outcome_bn')->label('Expected outcome (Bangla)')->rows(3)->section('Hackathon challenge'),
            Field::select('problem_owner_partner_id')->label('Problem owner (partner)')
                ->options(static::partnerOptions())->section('Hackathon challenge')
                ->help('Shown publicly only once the partner has signed.'),
        ];
    }

    /** @return array<int|string, string> */
    protected static function partnerOptions(): array
    {
        try {
            return \Modules\CMS\Models\Partner::query()->orderBy('name')->pluck('name', 'id')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function searchable(): array
    {
        return ['name', 'tagline'];
    }
}
