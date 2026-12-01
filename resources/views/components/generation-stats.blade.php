@props([
    /** The model that answered: "claude-sonnet-4-5". */
    'model' => null,
    'inputTokens' => null,
    'outputTokens' => null,
    /** Input tokens read from a cache. */
    'cachedTokens' => null,
    /** How long the answer took, in milliseconds. */
    'duration' => null,
    /** Output tokens a second. Worked out from `outputTokens` and `duration` when left out. */
    'tokensPerSecond' => null,
    /** What it cost, in the currency's units (0.0042), never a float you summed: pass the string your ledger holds. */
    'cost' => null,
    /** An ISO 4217 code. */
    'currency' => 'USD',
    /** Why the model stopped. A normal stop shows nothing; anything else ("length", "content_filter") is a warning badge. */
    'finishReason' => null,
    /** More rows, as [label => value], shown after the rest. */
    'items' => [],
    /** inline (one muted line) | popover (an info button opening the table) | table */
    'variant' => 'inline',
    /** Token counts as 1.2K rather than 1,234. */
    'compact' => false,
    /** The locale numbers are written in. Default: the app's. */
    'locale' => null,
    /** With `popover`: where the table opens, as ds::popover's `placement`. */
    'placement' => 'top-start',
    /** Names the list, and the popover's button. */
    'label' => 'Generation details',
    /** The badge for an unusual stop; `:reason` is the reason in words. */
    'finishText' => 'Stopped: :reason',
])

@php
    use Shipbytes\BladeUi\Support\AgentState;
    use Shipbytes\BladeUi\Support\Chart;
    use Shipbytes\BladeUi\Support\Money;
    use Shipbytes\BladeUi\Support\Popover;

    $variant = in_array($variant, ['inline', 'popover', 'table'], true) ? $variant : 'inline';
    $locale = filled($locale) ? (string) $locale : (function_exists('app') && app()->bound('translator') ? app()->getLocale() : 'en');
    $tokens = fn ($n) => Chart::format($n, ['compact' => (bool) $compact, 'decimals' => $compact ? null : 0, 'locale' => $locale]);
    $number = fn ($v) => is_numeric($v) && (float) $v >= 0 ? (float) $v : null;

    $in = $number($inputTokens);
    $out = $number($outputTokens);
    $cached = $number($cachedTokens);
    $ms = $number($duration);
    $speed = $number($tokensPerSecond) ?? ($out !== null && $ms ? $out / ($ms / 1000) : null);

    /*
     * Each row: its label (the dt, visible only in the table), its value as
     * written, the full value when that is abbreviated, and the short unit
     * the one-line form puts after the number (hidden from a screen reader,
     * which has the label).
     */
    $rows = [];
    if (filled($model)) {
        $rows[] = ['key' => 'model', 'label' => 'Model', 'value' => (string) $model, 'unit' => null, 'title' => null];
    }
    foreach ([['input', 'Input tokens', $in, 'in'], ['output', 'Output tokens', $out, 'out'], ['cached', 'Cached tokens', $cached, 'cached']] as [$key, $words, $n, $unit]) {
        if ($n !== null) {
            $rows[] = ['key' => $key, 'label' => $words, 'value' => $tokens($n), 'unit' => $unit, 'title' => $compact ? Chart::format($n, ['decimals' => 0, 'locale' => $locale]) : null];
        }
    }
    if ($ms !== null) {
        $rows[] = ['key' => 'duration', 'label' => 'Time', 'value' => AgentState::duration($ms / 1000, true), 'unit' => null, 'title' => AgentState::duration($ms / 1000)];
    }
    if ($speed !== null) {
        $rows[] = ['key' => 'speed', 'label' => 'Speed', 'value' => Chart::format($speed, ['decimals' => $speed < 10 ? 1 : 0, 'locale' => $locale]), 'unit' => 'tok/s', 'title' => null, 'tableUnit' => 'tokens a second'];
    }
    if (is_numeric($cost)) {
        // A cost under a unit is usually a fraction of a cent: two
        // significant figures of it, rather than a row of zeros.
        $places = Money::decimals((string) $currency);
        if ((float) $cost > 0 && (float) $cost < 1) {
            $least = $places;
            $places = max($places, min(6, (int) ceil(-log10((float) $cost)) + 1));
            // …but no trailing zero for it: 0.0009 is "$0.0009", not "$0.00090".
            while ($places > $least && round((float) $cost, $places - 1) === round((float) $cost, $places)) {
                $places--;
            }
        }
        $rows[] = ['key' => 'cost', 'label' => 'Cost', 'value' => Money::format((string) $cost, (string) $currency, $locale, $places, symbol: 'symbol'), 'unit' => null, 'title' => null];
    }
    foreach (is_iterable($items) ? $items : [] as $words => $value) {
        if (filled($value) && is_string($words)) {
            $rows[] = ['key' => 'item', 'label' => $words, 'value' => (string) $value, 'unit' => null, 'title' => null];
        }
    }

    // The stops a provider reports for an answer that simply ended.
    $reason = filled($finishReason) ? strtolower(trim((string) $finishReason)) : null;
    $normal = ['stop', 'end_turn', 'stop_sequence', 'eos', 'complete', 'completed', 'tool_use', 'tool_calls', 'function_call', 'pause_turn'];
    $warning = $reason !== null && ! in_array($reason, $normal, true)
        ? str_replace(':reason', str_replace(['_', '-'], ' ', match ($reason) {
            'max_tokens', 'max_output_tokens', 'model_length' => 'length',
            default => $reason,
        }), (string) $finishText)
        : null;

    $id = $attributes->get('id') ?? 'ds-gs-'.substr(md5($label.json_encode($rows).$reason), 0, 8);
    $placement = Popover::placement($placement);
    $recipe = Popover::recipe();
@endphp

@if ($variant === 'inline')
    {{-- One muted line. The separators are drawn, not read; each value is
         named by its dt. --}}
    <div {{ $attributes->except('id')->merge(['id' => $id, 'data-ds-generation-stats' => 'inline', 'class' => 'flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-meta text-fg-muted']) }}>
        <dl aria-label="{{ $label }}" class="flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-0.5">
            @foreach ($rows as $row)
                <div class="flex items-center gap-x-1.5">
                    @unless ($loop->first)<span aria-hidden="true">·</span>@endunless
                    <dt class="sr-only">{{ $row['label'] }}</dt>
                    <dd @class(['tabular-nums' => $row['key'] !== 'model', 'font-medium text-fg-body' => $row['key'] === 'model']) @if ($row['title']) title="{{ $row['title'] }}" @endif>{{ $row['value'] }}@if ($row['unit'])<span aria-hidden="true"> {{ $row['unit'] }}</span>@endif</dd>
                </div>
            @endforeach
        </dl>
        @if ($warning)
            <x-ds::badge tone="warning" :dot="true">{{ $warning }}</x-ds::badge>
        @endif
    </div>
@else
    @php
        $table = 'grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-meta';
    @endphp
    @if ($variant === 'table')
        <div {{ $attributes->except('id')->merge(['id' => $id, 'data-ds-generation-stats' => 'table', 'class' => 'flex min-w-0 flex-col items-start gap-2']) }}>
            @include('ds::partials.generation-stats-table')
        </div>
    @else
        {{--
            A native disclosure drawn as a popover: with no script at all its
            summary opens and closes it, in place above the button. With
            Alpine it also closes on Escape and on a press or focus outside,
            and x-ds-anchor (an enhancement) keeps it on screen.
        --}}
        <div {{ $attributes->except('id')->merge(['id' => $id, 'data-ds-generation-stats' => 'popover', 'class' => 'inline-flex min-w-0 items-center gap-2 align-middle']) }}>
            <details
                class="relative inline-block"
                data-ds-generation-stats-more
                x-data="{ open: false }"
                x-on:toggle="open = $el.open"
                x-on:click.outside="$el.open = false"
                x-on:focusout="if ($event.relatedTarget && ! $el.contains($event.relatedTarget)) $el.open = false"
                x-on:keydown.escape="if ($el.open) { $event.stopPropagation(); $el.open = false; $el.querySelector('summary').focus() }"
            >
                <summary class="grid size-7 cursor-pointer list-none place-items-center rounded-full text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                    <x-ds::icon name="information-circle" size="4" />
                    <span class="sr-only">{{ $label }}</span>
                </summary>
                <div
                    data-side="{{ Popover::side($placement) }}"
                    x-ds-anchor="{ open: open, reference: $el.previousElementSibling, placement: {{ \Illuminate\Support\Js::from($placement) }} }"
                    class="{{ $recipe['placements'][$placement] }} {{ $recipe['surface'] }} {{ $recipe['widths']['md'] }} motion-safe:transition-[opacity,scale] motion-safe:duration-popover-enter motion-safe:ease-enter motion-safe:starting:scale-95 motion-safe:starting:opacity-0"
                >
                    <p class="mb-2 text-meta font-semibold text-fg">{{ $label }}</p>
                    @include('ds::partials.generation-stats-table')
                </div>
            </details>
            @if ($warning)
                <x-ds::badge tone="warning" :dot="true">{{ $warning }}</x-ds::badge>
            @endif
        </div>
    @endif
@endif
