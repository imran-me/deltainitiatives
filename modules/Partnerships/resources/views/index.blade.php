{{--
    /partners (WP6, rendered by CMS BuildController::partners). Data: $logos (Partner::signed()), $audiences (key => label),
    $preselect (audience key|null), $typeOptions (PartnershipType slug => name). The inquiry form posts to partner.store.
    Signed logos only; the grid hides when there are none. No placeholder slots.
--}}
@php
    $doors = [
        'government' => ['Government', 'a2i, ministries, divisions and local government.', 'Request an idea brief', 'We send you screened ideas for a problem you name.'],
        'companies' => ['Companies', 'Firms with a real operating problem.', 'Sponsor a challenge', 'Put your problem in a Delta hackathon. Winners pitch to you.'],
        'development' => ['Development partners', 'UN agencies, NGOs and SDG bodies.', 'Co-host a Delta Challenge', 'Run a challenge around an SDG problem, with outcomes we report.'],
    ];
@endphp
<x-layouts.public title="Partners" description="Partner with Delta Initiatives: government, companies and development partners. We list a partner only after an agreement is signed.">

    <x-ui.page-hero
        eyebrow="Partners"
        title="Bring us a real problem."
        lead="Government, companies and development partners bring problems. We bring screened ideas and the people to build them."
        :ctas="[['label' => 'Start a conversation', 'href' => '#inquiry']]" />

    <x-ui.section tone="mist" id="audiences" eyebrow="Three ways" title="How we work with partners">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach($doors as $key => [$name, $who, $ask, $what])
                <article class="card flex h-full flex-col p-6" data-reveal>
                    <p class="micro">{{ $name }}</p>
                    <h3 class="mt-3 text-h3">{{ $ask }}</h3>
                    <p class="mt-2">{{ $what }}</p>
                    <p class="mt-2 text-small text-[var(--muted)]">{{ $who }}</p>
                    <a href="{{ route('partners', ['audience' => $key]) }}#inquiry" class="link mt-auto min-h-11 pt-4">{{ $ask }} <span aria-hidden="true">→</span></a>
                </article>
            @endforeach
        </div>
        <p class="mt-8 font-semibold text-[var(--heading)]">We list a partner only after an agreement is signed.</p>
    </x-ui.section>

    @if($logos->isNotEmpty())
        <x-ui.section id="signed" eyebrow="Signed" title="Partners">
            <ul class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4" role="list">
                @foreach($logos as $partner)
                    <li class="card grid place-items-center p-6 text-center">
                        @if($partner->website_url)<a href="{{ $partner->website_url }}" rel="noopener" target="_blank" class="grid place-items-center gap-3">@endif
                        @if($partner->logoUrl())
                            <img src="{{ $partner->logoUrl() }}" alt="{{ $partner->name }} logo" loading="lazy" decoding="async" width="160" height="64" class="h-16 w-auto object-contain">
                        @endif
                        <span class="text-small font-semibold text-[var(--heading)]">{{ $partner->name }}</span>
                        @if($partner->website_url)</a>@endif
                    </li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    <x-ui.section tone="mist" id="inquiry" eyebrow="Talk to us" title="Start a conversation" lead="We reply within three working days.">
        <div class="card p-6 sm:p-9">
            <x-flash class="mb-6" />
            <form method="POST" action="{{ route('partner.store') }}" class="space-y-6" data-guard novalidate>
                @csrf
                <x-honeypot />
                <x-form.errors-summary />

                <div class="grid gap-6 sm:grid-cols-2">
                    <x-form.select name="audience" label="You are" :options="$audiences" placeholder="Choose one" :value="$preselect" class="sm:col-span-2" />
                    <x-form.input name="organization" label="Organisation" required autocomplete="organization" maxlength="160" class="sm:col-span-2" />
                    <x-form.input name="contact_name" label="Your name" required autocomplete="name" maxlength="120" />
                    <x-form.input name="job_title" label="Job title" autocomplete="organization-title" maxlength="120" />
                    <x-form.input name="email" type="email" label="Work email" required autocomplete="email" maxlength="255" />
                    <x-form.input name="phone" type="tel" label="Phone" autocomplete="tel" maxlength="40" />
                    <x-form.input name="website" type="url" label="Website" placeholder="https://" autocomplete="url" maxlength="255" />
                    <x-form.input name="country" label="Country" value="Bangladesh" autocomplete="country-name" maxlength="80" />
                    @if($typeOptions)
                        <x-form.select name="partnership_type" label="Type of partnership" :options="$typeOptions" placeholder="Not sure yet" class="sm:col-span-2" />
                    @endif
                    <x-form.textarea name="message" label="What problem do you want solved?" required rows="6" maxlength="3000" hint="Who has the problem, how often, and what you have tried." class="sm:col-span-2" />
                </div>

                <x-form.checkbox name="consent" required>
                    Delta Initiatives may use these details to reply to my inquiry, as described in the <a href="{{ route('legal.show', 'privacy') }}" class="link">Privacy Policy</a>.
                </x-form.checkbox>

                <x-turnstile />

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-small text-[var(--muted)]">{{ __('core::ui.forms.required_note') }}</p>
                    <x-ui.button data-loading-text="{{ __('core::ui.forms.sending') }}">Send inquiry</x-ui.button>
                </div>
            </form>
        </div>
    </x-ui.section>
</x-layouts.public>
