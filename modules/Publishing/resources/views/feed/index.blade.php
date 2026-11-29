<x-layouts.public title="Feed" description="Updates, photos and ideas from Delta Initiatives.">
    <x-ui.page-hero eyebrow="Feed" title="What’s happening." lead="Updates, photos and ideas from Delta Initiatives. React, comment, share." />
    @include('publishing::feed.column', ['bn' => false])
</x-layouts.public>
