{{-- WP8: bn mirror shell. Until a native editor approves the copy, a /bn page shows the
     "Bangla version coming soon" banner and links to the English page (spec §5).
     Params: $title, $lead, $en (English URL), $bn (this URL), $eyebrow (optional).
     All strings here: [needs editor]. --}}
<x-layouts.public :title="$title" :description="$lead" :alternates="['en' => $en, 'bn' => $bn]">
    <x-ui.page-hero :eyebrow="$eyebrow ?? null" :title="$title" :lead="$lead"
        :ctas="[['label' => 'ইংরেজি সংস্করণ পড়ুন', 'href' => $en]]" />
    <x-ui.section tone="mist">
        <div class="card p-6" role="note">
            <h2 class="text-h3">বাংলা সংস্করণ শীঘ্রই<span class="full-stop">।</span></h2>
            <p class="mt-2">এই পাতার বাংলা লেখা এখনো সম্পাদনা চলছে। ততক্ষণ <a class="underline underline-offset-4" href="{{ $en }}" lang="en" hreflang="en">English version</a> দেখুন। আইডিয়া জমা দেওয়া ও ট্যালেন্ট হিসেবে যোগ দেওয়া এখনই বাংলায় করা যায়।</p>
            <div class="btns mt-6">
                <x-ui.button :href="route('bn.ideas.create')">আইডিয়া জমা দিন</x-ui.button>
                <x-ui.button :href="url('/bn/talent/join')" variant="secondary">ট্যালেন্ট হিসেবে যোগ দিন</x-ui.button>
            </div>
        </div>
    </x-ui.section>
</x-layouts.public>
