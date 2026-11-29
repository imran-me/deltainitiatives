{{-- Legal pages (privacy, terms, contributor agreement). Restyled to the Proof Notebook tokens (WP7). --}}
<x-layouts.public :title="$page->title" :description="$page->summary">
    <x-ui.page-hero eyebrow="Legal" :title="$page->title" :lead="$page->summary" />

    <section class="section-pad tone-paper pt-0">
        <div class="wrap grid gap-12 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                <div class="space-y-6 lg:sticky lg:top-28">
                    <dl class="card space-y-3 p-5 text-small">
                        <div class="flex justify-between gap-4"><dt class="micro">Version</dt><dd class="font-mono" lang="en">{{ $page->version }}</dd></div>
                        @if($page->effective_date)
                            <div class="flex justify-between gap-4"><dt class="micro">Effective</dt><dd class="font-mono" lang="en">{{ $page->effective_date->format('j M Y') }}</dd></div>
                        @endif
                        @if($page->updated_at)
                            <div class="flex justify-between gap-4"><dt class="micro">Updated</dt><dd class="font-mono" lang="en">{{ $page->updated_at->format('j M Y') }}</dd></div>
                        @endif
                    </dl>
                    @if($others->isNotEmpty())
                        <nav aria-label="Other legal documents">
                            <p class="micro">Also read</p>
                            <ul class="mt-3 space-y-2" role="list">
                                @foreach($others as $other)
                                    <li><a href="{{ route('legal.show', $other->slug) }}" class="link text-small">{{ $other->title }}</a></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                    @if(filled(setting('contact_email')))
                        <p class="text-small text-[var(--muted)]">Questions? <a href="mailto:{{ setting('contact_email') }}" class="link">{{ setting('contact_email') }}</a></p>
                    @endif
                </div>
            </aside>
            <article class="prose-delta max-w-3xl lg:col-span-8 lg:col-start-5">
                {{ markdown($page->body) }}
            </article>
        </div>
    </section>
</x-layouts.public>
