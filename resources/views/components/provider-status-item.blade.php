@props([
    /** The provider or model: "OpenAI", "claude-sonnet-4-5". */
    'name',
    /** operational | degraded | down | maintenance | unknown (and the words status pages use: up, partial_outage, major_outage…). */
    'status' => 'unknown',
    /** A line on what is wrong: "Elevated errors on embeddings". */
    'message' => null,
    /** The last measured response time, in milliseconds. */
    'latency' => null,
    /** When it was last checked: a DateTimeInterface or an ISO 8601 string, shown relative ("2 minutes ago"). */
    'checkedAt' => null,
    /** The provider's own status page. */
    'href' => null,
    /** The provider's logo, an image URL. The `logo` slot takes markup instead. */
    'logo' => null,
    /** The last checks, oldest first, as statuses (or true and false): drawn as a row of small blocks. */
    'uptime' => null,
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    use Shipbytes\BladeUi\Support\AgentState;
    use Shipbytes\BladeUi\Support\ProviderState;

    $state = ProviderState::normalise($status);
    $word = ProviderState::word($state, is_array($statusText) ? $statusText : null);
    $tone = ProviderState::tone($state);
    $logo = \Shipbytes\BladeUi\Support\Url::picture($logo);
    $link = \Shipbytes\BladeUi\Support\Url::read($href);
    $when = \Shipbytes\BladeUi\Support\Moment::of($checkedAt, null, 'relative');
    $ms = is_numeric($latency) && (float) $latency >= 0 ? (float) $latency : null;

    // Literal, for the scanner.
    $colours = [
        'neutral' => 'text-fg-muted',
        'accent' => 'text-accent',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ];
    $blocks = [
        'operational' => 'bg-success',
        'degraded' => 'bg-warning',
        'down' => 'bg-danger',
        'maintenance' => 'bg-accent',
        'unknown' => 'bg-fg/15',
    ];

    /*
     * The checks, as a picture with its words: a status page's row of
     * blocks, named by how many of each there were, so the colour is never
     * the only carrier.
     */
    $checks = [];
    foreach (is_iterable($uptime) ? $uptime : [] as $check) {
        $checks[] = ProviderState::normalise($check);
    }
    $checksText = null;
    if ($checks !== []) {
        $tally = array_count_values($checks);
        $checksText = AgentState::count('Last check|Last :count checks', count($checks)).': '.implode(', ', array_map(
            fn ($s) => $tally[$s].' '.strtolower(ProviderState::word($s, is_array($statusText) ? $statusText : null)),
            array_values(array_filter(ProviderState::STATUSES, fn ($s) => isset($tally[$s]))),
        ));
    }
@endphp

<li data-ds-provider-state="{{ $state }}" {{ $attributes->merge(['class' => 'flex min-w-0 items-start gap-3 py-2.5 group-data-[layout=grid]/providers:rounded-panel group-data-[layout=grid]/providers:border group-data-[layout=grid]/providers:border-border group-data-[layout=grid]/providers:bg-surface group-data-[layout=grid]/providers:p-3']) }}>
    @isset($logo)
        <span aria-hidden="true" class="mt-0.5 flex size-5 shrink-0 items-center justify-center">{{ $logo }}</span>
    @elseif ($logo)
        <img src="{{ $logo }}" alt="" width="20" height="20" loading="lazy" class="mt-0.5 size-5 shrink-0 rounded-[4px]" />
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
            <p class="min-w-0 truncate text-body font-medium text-fg">
                @if ($link['safe'])
                    <a href="{{ $link['raw'] }}" rel="noopener noreferrer" target="_blank" class="rounded-chip hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $name }}<span class="sr-only">, status page, opens in a new tab</span></a>
                @else
                    {{ $name }}
                @endif
            </p>
            <p class="flex shrink-0 items-center gap-1.5 text-meta">
                <span aria-hidden="true" class="inline-flex {{ $colours[$tone] }}"><x-ds::icon :name="ProviderState::icon($state)" :variant="ProviderState::variant($state) === 'solid' ? 'mini' : 'outline'" size="4" /></span>
                <span class="font-medium text-fg-body">{{ $word }}</span>
                @if ($ms !== null)
                    <span class="tabular-nums text-fg-muted"><span aria-hidden="true">· </span><span class="sr-only">, latency </span>{{ \Shipbytes\BladeUi\Support\Chart::format($ms, ['decimals' => 0]) }} ms</span>
                @endif
            </p>
        </div>
        @if (filled($message))
            <p class="text-meta text-fg-muted">{{ $message }}</p>
        @endif
        @if ($checks !== [] || $when)
            <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-1">
                @if ($checks !== [])
                    <span role="img" aria-label="{{ $checksText }}" class="flex h-4 min-w-0 items-stretch gap-px overflow-hidden">
                        @foreach ($checks as $check)
                            <span class="w-1 shrink-0 rounded-[1px] {{ $blocks[$check] }}"></span>
                        @endforeach
                    </span>
                @endif
                @if ($when)
                    <p class="text-meta text-fg-muted">Checked <time datetime="{{ $when['datetime'] }}" @if ($when['title']) title="{{ $when['title'] }}" @endif>{{ $when['text'] }}</time></p>
                @endif
            </div>
        @endif
    </div>
</li>
