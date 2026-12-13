<form method="post" action="{{ route('xkar.publishing.thumbnail.fill') }}">
    @csrf
    <button type="submit">Generate missing story and page thumbnails</button>
    <p>Fills entries that have no image, including drafts.</p>
</form>
