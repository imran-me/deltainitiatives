<?php

namespace Modules\Publishing\Admin;

use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Support\Field;
use Modules\Admin\Support\Resource;
use Modules\Publishing\Models\FeedAnnouncement;

class FeedAnnouncementResource extends Resource
{
    public static string $model = FeedAnnouncement::class;
    public static string $slug = 'feed-announcements';
    public static string $label = 'Feed announcements';
    public static string $singular = 'Announcement';
    public static ?string $description = 'Short announcements beside the Feed (up to 4 at a time). Use confirmed facts only.';
    public static string $icon = 'newspaper';
    public static string $group = 'Content';
    public static string $permission = 'content.manage';
    public static int $navOrder = 71;

    public function fields(): array
    {
        $link = fn (string $attribute, mixed $value, \Closure $fail) => preg_match('#^(/(?![/\\\\])|https://)#i', trim((string) $value))
            ? null : $fail('Use a page on this site, like /impact/eon, or an address starting with https://');

        return [
            Field::text('title')->required()->maxLength(160)->onIndex(),
            Field::textarea('body')->label('Text')->rows(2)->maxLength(400),
            Field::text('link_url')->label('Link')->maxLength(255)->rules([$link])->help('A page on this site, like /impact/eon, or an address starting with https://'),
            Field::text('link_label')->label('Link text')->maxLength(80),
            Field::datetime('starts_at')->label('Show from (optional)'),
            Field::datetime('ends_at')->label('Hide after (optional)')->onIndex(),
            Field::text('title_bn')->label('Title (Bangla)')->maxLength(160)->help('Shows on the Bangla feed only when this is filled in. Use approved Bangla.'),
            Field::textarea('body_bn')->label('Text (Bangla)')->rows(2)->maxLength(400),
            Field::text('link_label_bn')->label('Link text (Bangla)')->maxLength(80),
            Field::number('sort_order')->label('Order')->required()->default(0),
            Field::boolean('is_published')->label('Published')->default(true)->onIndex(),
        ];
    }

    public function title(Model $record): string
    {
        return (string) $record->title;
    }
}
