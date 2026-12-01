{{-- ds::sources' cards: the first `max`, then the rest under "+N more". A
     partial so the collapsed and open forms draw one list, each inside an
     element of its own. --}}
<ol aria-labelledby="{{ $id }}-label" class="{{ $list }}">
    @foreach ($shown as $r)
        <li class="{{ $item }}"><x-ds::source-card class="w-full" :number="$r['number']" :title="$r['title']" :url="$r['url']" :favicon="$r['favicon']" :snippet="$r['snippet']" :variant="$variant" :anchor="$anchor" :target="$target" /></li>
    @endforeach
</ol>

@if ($rest !== [])
    {{-- The rest, natively: in the page, found by find-in-page, and
         open with no script. --}}
    <details class="group/more min-w-0">
        <summary class="{{ $summary }}">
            {{ str_replace(':count', (string) count($rest), (string) $moreLabel) }}
            <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/more:rotate-180 {{ $chevron }}" />
        </summary>
        <ol aria-labelledby="{{ $id }}-label" start="{{ $keep + 1 }}" class="mt-2 {{ $list }}">
            @foreach ($rest as $r)
                <li class="{{ $item }}"><x-ds::source-card class="w-full" :number="$r['number']" :title="$r['title']" :url="$r['url']" :favicon="$r['favicon']" :snippet="$r['snippet']" :variant="$variant" :anchor="$anchor" :target="$target" /></li>
            @endforeach
        </ol>
    </details>
@endif

