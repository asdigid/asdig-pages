<figure class="xkar-story-figure">
    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy" decoding="async">
    @if ($image['caption'] !== '')
        <figcaption>{{ $image['caption'] }}</figcaption>
    @endif
</figure>
