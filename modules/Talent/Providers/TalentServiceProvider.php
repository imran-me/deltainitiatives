<?php

namespace Modules\Talent\Providers;

use Illuminate\Support\Facades\Schema;
use Modules\Core\Support\ModuleServiceProvider;
use Modules\Core\Support\Sitemap;
use Modules\Talent\Admin\EngagementResource;
use Modules\Talent\Admin\TalentResource;
use Modules\Talent\Models\Talent;
use Throwable;

class TalentServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Talent';

    protected string $alias = 'talent';

    protected array $resources = [TalentResource::class, EngagementResource::class];

    public function boot(): void
    {
        parent::boot();

        $this->app->make(Sitemap::class)->add(function () {
            $urls = [
                ['loc' => route('talent.index'), 'changefreq' => 'weekly', 'priority' => 0.8],
                ['loc' => route('talent.join'), 'changefreq' => 'monthly', 'priority' => 0.8],
                ['loc' => route('bn.talent.join'), 'changefreq' => 'monthly', 'priority' => 0.7],
            ];

            try {
                if (Schema::hasTable('talents')) {
                    Talent::query()->publiclyVisible()->get(['slug', 'updated_at'])->each(function (Talent $t) use (&$urls) {
                        $urls[] = ['loc' => route('talent.show', $t->slug), 'lastmod' => $t->updated_at?->toAtomString(), 'changefreq' => 'monthly', 'priority' => 0.5];
                    });
                }
            } catch (Throwable) {
                // Sitemap must not fail before migrations run.
            }

            return $urls;
        });
    }
}
