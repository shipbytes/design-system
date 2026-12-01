{{--
    ds::metric-ticker's items, drawn twice for a marquee: the second time
    as `copy`, inside an inert and aria-hidden list, where no item may be a
    live region (it would speak every figure twice).
--}}
@foreach ($rows as $r)
    <li class="{{ $item }}">
        @if ($r['href'])
            <a href="{{ $r['href'] }}" class="{{ $link }}">
        @else
            <div class="flex min-w-0 flex-col gap-0.5">
        @endif
            {{-- Not a live region unless asked: a ticker that spoke every
                 change would never stop. --}}
            <span class="flex min-w-0 flex-col gap-0.5" @if ($r['announce'] && ! $copy) aria-live="polite" aria-atomic="true" @endif>
                <span class="truncate text-meta text-fg-muted group-hover/item:text-fg-body">{{ $r['label'] }}</span>
                @if (is_numeric($r['value']))
                    <x-ds::counter :value="$r['value']" :format="$r['format']" :size="$counter" class="font-semibold text-fg" />
                @else
                    <span @class(['whitespace-nowrap font-semibold text-fg', ['md' => 'text-body', 'lg' => 'text-title', 'xl' => 'text-display'][$counter]])>{{ $r['value'] ?? '—' }}</span>
                @endif
            </span>
        @if ($r['href'])
            </a>
        @else
            </div>
        @endif

        @if ($r['chip'])
            <span class="inline-flex items-center gap-0.5 rounded-chip px-1.5 py-0.5 text-meta font-medium tabular-nums {{ $r['chip'][0] }}">
                @if ($r['chip'][2])
                    <x-ds::icon :name="$r['chip'][2]" variant="micro" size="3" />
                @endif
                {{ $r['chip'][1] }}{{ $r['delta'] }}%
            </span>
        @endif

        @if ($r['trend'] !== null)
            <x-ds::sparkline :values="$r['trend']" :tone="$r['tone']" width="sm" height="md" :label="$r['label']" />
        @endif
    </li>
@endforeach
