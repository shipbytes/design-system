@props([
    /**
     * The providers, as rows: `name`, `status`, `message`, `latency` (ms),
     * `checkedAt`, `href` (their status page), `logo` (an image URL),
     * `uptime` (the last checks). Or ds::provider-status-item in the slot.
     */
    'providers' => [],
    /** list | grid | inline (one pill summing them up: "All systems operational", "2 degraded"). */
    'variant' => 'list',
    /** Names the list. */
    'label' => 'AI providers',
    /** With `inline`: the pill links here (your own status page). */
    'href' => null,
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
    /** The summary's words: `all`, `none`, a "one|many" form per status with :count, and `overall.{status}` (what is announced). */
    'summaryText' => [],
])

@php
    use Shipbytes\BladeUi\Support\ProviderState;

    $variant = in_array($variant, ['list', 'grid', 'inline'], true) ? $variant : 'list';

    /*
     * The items have rendered by the time this runs, so the summary reads
     * the statuses they left in the slot, as agent-timeline counts its rows.
     */
    $html = trim((string) $slot);
    $statuses = [];
    foreach (is_iterable($providers) ? $providers : [] as $row) {
        $statuses[] = ((array) $row)['status'] ?? 'unknown';
    }
    preg_match_all('/data-ds-provider-state="([a-z]+)"/', $html, $found);
    $summary = ProviderState::summary([...$statuses, ...$found[1]], is_array($summaryText) ? $summaryText : []);

    $colours = [
        'neutral' => 'text-fg-muted',
        'accent' => 'text-accent',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ];
    $tone = ProviderState::tone($summary['state']);
    $link = \Shipbytes\BladeUi\Support\Url::read($href);
    $listClass = $variant === 'grid'
        ? 'group/providers grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3'
        : 'group/providers flex min-w-0 flex-col divide-y divide-divider';
    $pill = 'inline-flex w-fit max-w-full items-center gap-2 rounded-full border border-border bg-surface py-1 ps-2 pe-3 text-meta';
@endphp

@if ($variant === 'inline')
    {{--
        The pill is the summary; the live region inside it says only the
        overall state, so a poll that changes a count, or nothing, is
        silent, and one that changes the state is read once.
    --}}
    <span data-ds-provider-status="inline" data-ds-provider-state="{{ $summary['state'] }}" {{ $attributes->merge(['class' => 'inline-flex max-w-full align-middle']) }}>
        <span role="status" aria-live="polite" class="sr-only">{{ $summary['overall'] }}</span>
        @if ($link['safe'] || (filled($href) && str_starts_with((string) $href, '/')))
            <a href="{{ $link['safe'] ? $link['raw'] : $href }}" class="{{ $pill }} hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                <span aria-hidden="true" class="inline-flex {{ $colours[$tone] }}"><x-ds::icon :name="ProviderState::icon($summary['state'])" :variant="ProviderState::variant($summary['state']) === 'solid' ? 'mini' : 'outline'" size="4" /></span>
                <span class="truncate font-medium text-fg-body">{{ $summary['text'] }}</span>
            </a>
        @else
            <span class="{{ $pill }}">
                <span aria-hidden="true" class="inline-flex {{ $colours[$tone] }}"><x-ds::icon :name="ProviderState::icon($summary['state'])" :variant="ProviderState::variant($summary['state']) === 'solid' ? 'mini' : 'outline'" size="4" /></span>
                <span class="truncate font-medium text-fg-body">{{ $summary['text'] }}</span>
            </span>
        @endif
    </span>
@else
    <ul
        aria-label="{{ $label }}"
        data-ds-provider-status="{{ $variant }}"
        data-layout="{{ $variant }}"
        {{ $attributes->merge(['class' => $listClass]) }}
    >
        @foreach (is_iterable($providers) ? $providers : [] as $row)
            @php $row = (array) $row; @endphp
            <x-ds::provider-status-item
                :name="$row['name'] ?? ''"
                :status="$row['status'] ?? 'unknown'"
                :message="$row['message'] ?? null"
                :latency="$row['latency'] ?? null"
                :checkedAt="$row['checkedAt'] ?? null"
                :href="$row['href'] ?? null"
                :logo="$row['logo'] ?? null"
                :uptime="$row['uptime'] ?? null"
                :statusText="$statusText"
            />
        @endforeach
        {{ $slot }}
    </ul>
@endif
