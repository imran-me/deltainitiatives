<?php

namespace Modules\Publishing\Admin;

use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Support\Field;
use Modules\Admin\Support\Resource;
use Modules\Publishing\Models\FounderIdea;

class FounderIdeaResource extends Resource
{
    public static string $model = FounderIdea::class;
    public static string $slug = 'founder-ideas';
    public static string $label = 'Founder ideas';
    public static string $singular = 'Founder idea';
    public static ?string $description = 'The founder\'s own ideas, in their own section on the Ideas page. They have no receipt or score. Use confirmed, public facts only. The SHA-256 fingerprint and its date are made automatically whenever an idea\'s English text changes.';
    public static string $icon = 'sparkles';
    public static string $group = 'Content';
    public static string $permission = 'content.manage';
    public static int $navOrder = 62;

    public function fields(): array
    {
        $link = fn (string $attribute, mixed $value, \Closure $fail) => preg_match('#^(/(?![/\\\\])|https://)#i', trim((string) $value))
            ? null : $fail('Use a page on this site, like /impact/eon, or an address starting with https://');

        return [
            Field::text('name')->required()->maxLength(60)->onIndex(),
            Field::text('slug')->required()->unique()->maxLength(120)->help('Link to this idea: /ideas#idea-{slug}')->rules(['regex:/^[a-z0-9-]+$/']),
            Field::text('tagline')->required()->maxLength(160)->onIndex(),
            Field::textarea('problem')->label('The problem (optional)')->rows(2)->maxLength(300),
            Field::textarea('solution')->label('The idea')->required()->rows(3)->maxLength(400),
            Field::text('status')->label('Real result so far (optional)')->maxLength(160)->help('Only something you can show evidence for. Name the team if it was a team result.'),
            Field::text('credit')->label('Idea owner')->required()->maxLength(160)->onIndex(),
            Field::text('registered')->label('Registered (date from founder)')->maxLength(60)->onIndex()->help('For example: January 2026. The page says this date comes from the founder.'),
            Field::text('link_url')->label('Link')->maxLength(255)->rules([$link])->help('A page on this site, like /impact/eon, or an address starting with https://'),
            Field::text('link_label')->label('Link text')->maxLength(80),
            Field::image('logo_path')->label('Logo (optional)')->directory('founder-ideas')->help('Use a logo made for a light background. Saving without a new file keeps the current logo.')
                ->displayUsing(fn (Model $record) => new \Illuminate\Support\HtmlString($record->logoUrl()
                    ? '<img src="'.e($record->logoUrl()).'" alt="" class="h-10 w-auto max-w-24 object-contain">' : '—')),
            Field::text('name_bn')->label('Name (Bangla)')->maxLength(60)->help('This idea shows on the Bangla page once its Bangla name, tagline, idea and "Idea owner" are filled in, and so is all of Settings > Founder ideas (Bangla page).'),
            Field::text('tagline_bn')->label('Tagline (Bangla)')->maxLength(160),
            Field::textarea('problem_bn')->label('The problem (Bangla)')->rows(2)->maxLength(300),
            Field::textarea('solution_bn')->label('The idea (Bangla)')->rows(3)->maxLength(400),
            Field::text('status_bn')->label('Real result so far (Bangla)')->maxLength(160),
            Field::text('credit_bn')->label('Idea owner (Bangla)')->maxLength(160),
            Field::text('registered_bn')->label('Registered date (Bangla)')->maxLength(60),
            Field::text('link_label_bn')->label('Link text (Bangla)')->maxLength(80),
            Field::number('sort_order')->label('Order')->required()->default(0),
            Field::boolean('is_published')->label('Published')->default(true)->onIndex(),
        ];
    }

    public function title(Model $record): string
    {
        return (string) $record->name;
    }
}
