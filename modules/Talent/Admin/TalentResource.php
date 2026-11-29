<?php

namespace Modules\Talent\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\Admin\Support\Field;
use Modules\Admin\Support\Resource;
use Modules\Talent\Models\Talent;

/**
 * Talent profiles. A profile shows on /talent only when "Public" is on AND
 * verified_at AND photo_consent_at are set. Email and rate band stay private.
 */
class TalentResource extends Resource
{
    public static string $model = Talent::class;
    public static string $slug = 'talents';
    public static string $label = 'Talent';
    public static string $singular = 'Talent';
    public static ?string $description = 'Verified talent profiles. Public only when Public is on, Verified at and Photo consent at are both set. Create one from a Join application with "Convert to talent".';
    public static string $icon = 'users';
    public static string $group = 'Talent';
    public static string $permission = 'content.manage';
    public static int $navOrder = 20;

    public function fields(): array
    {
        return [
            Field::text('name_en')->label('Name (English)')->required()->maxLength(120),
            Field::text('name_bn')->label('Name (Bangla)')->maxLength(120),
            Field::text('slug')->help('Leave blank to generate from the name. Lowercase letters, digits and dashes.')->maxLength(140),
            Field::text('discipline')->maxLength(120),
            Field::text('university')->maxLength(160),
            Field::textarea('bio_en')->label('Bio (English, about 80 words)')->rows(4)->maxLength(700),
            Field::textarea('bio_bn')->label('Bio (Bangla)')->rows(4)->maxLength(1200),
            Field::text('skills_text')->label('Skills')->help('Comma separated. The first 3 show on the card.')->maxLength(600),
            Field::textarea('portfolio_text')->label('Portfolio')->rows(4)->help('One per line: "Title | https://link" or just a link.')->maxLength(3000),
            Field::select('availability')->options(Talent::AVAILABILITY)->required(),
            Field::image('photo')->label('Photo (square)')->directory('talent')->disk('public'),
            Field::datetime('photo_consent_at')->label('Photo consent at')->help('Set only after written consent to show the photo publicly.'),
            Field::datetime('verified_at')->label('Verified at')->help('Set after the skills check.'),
            Field::boolean('is_public')->label('Public'),
            Field::email('email')->label('E-mail (private)')->maxLength(255),
            Field::text('rate_band')->label('Rate band (private, never shown)')->maxLength(60),
        ];
    }

    public function indexFields(): array
    {
        return [
            Field::text('name_en')->label('Name'),
            Field::text('discipline'),
            Field::select('availability')->options(Talent::AVAILABILITY),
            Field::text('is_public')->label('On site')->displayUsing(fn (Talent $t) => new HtmlString($t->isPubliclyVisible()
                ? '<span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-inset ring-emerald-200">Live</span>'
                : '<span class="inline-flex rounded-full bg-navy-50 px-2 py-0.5 text-xs font-medium text-navy-600 ring-1 ring-inset ring-navy-100">Hidden</span>')),
            Field::datetime('updated_at')->label('Updated'),
        ];
    }

    public function searchable(): array
    {
        return ['name_en', 'name_bn', 'discipline', 'university', 'email'];
    }

    public function filters(): array
    {
        return ['availability' => ['label' => 'Availability', 'options' => Talent::AVAILABILITY]];
    }

    public function applyDefaultSort(Builder $query): Builder
    {
        return $query->latest('id');
    }

    public function title(Model $record): string
    {
        /** @var Talent $record */
        return (string) $record->name_en;
    }

    public function notice(): ?string
    {
        $live = Talent::query()->publiclyVisible()->count();

        return $live < Talent::MIN_PUBLIC
            ? "{$live} live profile(s). The public talent grid stays hidden until ".Talent::MIN_PUBLIC.' are live.'
            : null;
    }
}
