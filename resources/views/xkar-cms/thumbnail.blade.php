@if (!empty($thumbnailEntry->cover_path))
    <img class="xkar-card-thumbnail" src="{{ route('xkar.publishing.image', $thumbnailEntry->cover_path) }}"
        alt="" width="480" height="270" loading="lazy" decoding="async">
@endif
