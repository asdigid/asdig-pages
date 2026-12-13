@php $editorialLevel = \App\Support\XkarAccess::level(auth()->id(), $kind); @endphp
@if (isset(\App\Support\XkarAccess::SECTIONS[$kind]) && (!$entry || !$entry->published))
    @if (($entry->review_state ?? 'draft') === 'in_review' && $editorialLevel >= 2)
        <button type="submit" name="intent" value="approve">Approve for publishing</button>
    @else
        <button type="submit" name="intent" value="review">Submit for review</button>
    @endif
@endif
