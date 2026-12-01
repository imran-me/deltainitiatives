{{-- A person's public photo (only if they added one), or their initials. $person (User|null), $name --}}
<span class="feed-av"><!--user-->@if($photo = $person?->publicPhotoUrl())<img src="{{ $photo }}" alt="{{ $name }}" width="96" height="96" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ initials($name) }}</span>@endif<!--/user--></span>
