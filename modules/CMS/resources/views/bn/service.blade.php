{{-- WP8 bn mirror. Copy [needs editor]. --}}
@include('cms::bn.partials.soon', ['title' => $s['title'] ?? 'সেবা', 'eyebrow' => 'সেবা', 'lead' => \Illuminate\Support\Str::limit($s['lead'] ?? '', 150), 'en' => route('services.show', $slug), 'bn' => url('/bn/services/'.$slug)])
