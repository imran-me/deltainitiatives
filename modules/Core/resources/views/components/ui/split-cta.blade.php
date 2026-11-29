{{--
    <x-ui.split-cta />
    No props. 3-column final CTA: Students · Organisations · Government & SDG partners.
    Links: submit idea / join as talent, partner inquiry / hire, partners (request an idea brief).
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $r = function (array $names, string $path) {
        foreach ($names as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        return url($path);
    };
    $cols = [
        [
            $bn ? 'শিক্ষার্থী' : 'Students',
            $bn ? 'একটি আইডিয়া আনুন বা ট্যালেন্ট হিসেবে যোগ দিন' : 'Bring an idea or join as talent',
            [[$bn ? 'আইডিয়া জমা দিন' : 'Submit an idea', $r(['ideas.create'], '/submit-an-idea')], [$bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent', $r(['talent.join'], '/talent/join')]],
        ],
        [
            $bn ? 'প্রতিষ্ঠান' : 'Organisations',
            $bn ? 'একটি সমস্যা আনুন বা একটি টিম নিন' : 'Bring us a problem or hire a team',
            [[$bn ? 'টিম নিন' : 'Hire a team', $r(['hire', 'hire.create'], '/hire')], [$bn ? 'সমস্যা আনুন' : 'Bring a problem', $r(['partner.create', 'partners'], '/partners')]],
        ],
        [
            $bn ? 'সরকার ও এসডিজি অংশীদার' : 'Government & SDG partners',
            $bn ? 'একটি আইডিয়া ব্রিফ চান' : 'Request an idea brief',
            [[$bn ? 'ব্রিফ চান' : 'Request a brief', $r(['partners'], '/partners').'#government']],
        ],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'grid gap-6 md:grid-cols-3']) }}>
    @foreach($cols as [$who, $line, $links])
        <div class="card flex flex-col p-6 md:p-8">
            <p class="micro">{{ $who }}</p>
            <p class="mt-3 text-h3">{{ $line }}</p>
            <ul class="mt-auto space-y-1 pt-6">
                @foreach($links as [$label, $href])
                    <li><a href="{{ $href }}" class="link inline-flex min-h-11 items-center">{{ $label }} <span aria-hidden="true" class="ml-1">→</span></a></li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
