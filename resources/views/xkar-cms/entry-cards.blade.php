@php
    $cardQuery = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
        ->where('kind', $cardKind)->where('published', true);
    if ($cardKind === 'pages') {
        $cardQuery->where('parent_id', $cardParent->id);
    }
    $cardEntries = $cardQuery->orderBy('display_order')->orderBy('id')->get();
@endphp
@if ($cardEntries->isNotEmpty())
    <div class="grid {{ $cardKind === 'pages' ? 'three' : '' }}">
        @foreach ($cardEntries as $card)
            @php($cardUrl = $cardKind === 'pages' ? route('xkar.pages.child', [$cardParent->slug, $card->slug]) : url('/portfolio/'.$card->slug))
            <article @if (!empty($homepageCards)) class="xkar-clickable-card" @endif>
            @include('xkar-cms.thumbnail', ['thumbnailEntry' => $card])
                @if (empty($homepageCards))
                    <h3><a href="{{ $cardUrl }}">{{ $card->title }}</a></h3>
                @else
                    <h3>{{ $card->title }}</h3>
                @endif
                @if (filled($card->summary)) <p>{{ $card->summary }}</p> @endif
                @if (!empty($homepageCards))
                    <a class="xkar-card-link" href="{{ $cardUrl }}" aria-label="Read more about {{ $card->title }}">Read more <span aria-hidden="true">→</span></a>
                @endif
            </article>
        @endforeach
    </div>
@elseif (!empty($cardEmpty))
    <p>{{ $cardEmpty }}</p>
@endif
