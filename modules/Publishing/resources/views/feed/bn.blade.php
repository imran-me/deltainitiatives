<x-layouts.public title="ফিড" description="ডেল্টা ইনিশিয়েটিভসের আপডেট, ছবি ও আইডিয়া।">
    <x-ui.page-hero eyebrow="ফিড" title="কী ঘটছে।" lead="আপডেট, ছবি ও আইডিয়া। প্রতিক্রিয়া জানান, মন্তব্য করুন, শেয়ার করুন।" />
    @include('publishing::feed.column', ['bn' => true])
</x-layouts.public>
