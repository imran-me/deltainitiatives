{{-- /people/{person}. Real counts only; no votes, supporters or points. --}}
@php
    abort_if((bool) ($person->is_demo ?? false), 404);
    $furthest = $person->ideas->max('stage');
    $stageLabel = $furthest !== null ? (\Modules\Publishing\Models\PublicIdea::STAGES[$furthest] ?? null) : null;
@endphp
<x-layouts.public :title="$person->name" :description="trim($person->role.'. '.$person->bio)">
    <x-ui.section>
        <nav class="mb-6 text-sm text-[var(--muted)]" aria-label="Breadcrumb"><a class="link" href="{{ route('home') }}">Home</a> / <a class="link" href="{{ route('people') }}">People</a> / {{ $person->loc('name') }}</nav>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
            <x-publishing::avatar :person="$person" class="size-24" />
            <div>
                <p class="micro">{{ \Modules\Publishing\Models\Person::KINDS[$person->kind] ?? $person->kind }}</p>
                <h1 class="mt-2 text-h1">{{ $person->loc('name') }}</h1>
                @if($person->role)<p class="lead mt-2">{{ $person->loc('role') }}</p>@endif
            </div>
        </div>
        @if($person->bio)<p class="mt-8 max-w-prose">{{ $person->loc('bio') }}</p>@endif
        @if($person->ideas->isNotEmpty())
            <dl class="mt-8 grid max-w-xl grid-cols-2 gap-4">
                <div class="card p-5"><dt class="micro">Published ideas</dt><dd class="mt-2 text-h3">{{ $person->ideas->count() }}</dd></div>
                @if($stageLabel)<div class="card p-5"><dt class="micro">Furthest stage</dt><dd class="mt-2 text-h3">{{ $stageLabel }}</dd></div>@endif
            </dl>
        @endif
    </x-ui.section>

    @if($person->ideas->isNotEmpty())
        <x-ui.section tone="mist" eyebrow="Contributions" title="Ideas">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($person->ideas as $idea)@include('publishing::ideas.tile', ['idea' => $idea])@endforeach</div>
        </x-ui.section>
    @endif
</x-layouts.public>
