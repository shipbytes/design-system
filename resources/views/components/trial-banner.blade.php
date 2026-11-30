@props([
    /** bar (a ds::announcement-bar above the app) | card (in the page) */
    'variant' => 'bar',
    /** When the trial ends: a date string or a DateTimeInterface, read against the server's clock. */
    'endsAt' => null,
    /** Or the whole days left, if the host counts them: 0 is the last day, below 0 has ended. */
    'daysLeft' => null,
    /** The trial's length in days, for the ring. */
    'total' => 14,
    /** At this many days left or fewer, the banner turns warning. The last day and after are danger. */
    'warnAt' => 3,
    /** Where the upgrade lives. */
    'href' => null,
    /** The link's words. */
    'actionLabel' => 'Upgrade',
    /** A localStorage key: dismissed stays dismissed on later loads. Needs the package's script. */
    'dismissKey' => null,
    /** With two or more days left. `:count` is the number. */
    'message' => 'Your trial ends in :count days.',
    'tomorrowMessage' => 'Your trial ends tomorrow.',
    'todayMessage' => 'Your trial ends today.',
    'expiredMessage' => 'Your trial has ended.',
    /** The region's name, for the bar. */
    'label' => 'Trial',
    /** The CSP nonce for dismissKey's pre-paint check. Defaults to Vite's. */
    'nonce' => null,
])

@php
    if ($endsAt === null && ($daysLeft === null || $daysLeft === '')) {
        throw new \InvalidArgumentException(
            'ds::trial-banner needs `endsAt` (the date the trial ends) or `daysLeft` (whole days remaining).'
        );
    }

    /*
     * Days are counted on the server, once, in calendar days: ends later
     * today is 0, "today"; ends tomorrow at any hour is 1. Nothing ticks in
     * the browser, so a page left open overnight says what it said when it
     * was rendered, which is the honest limit of a server-rendered banner.
     */
    if ($endsAt !== null) {
        $end = \Illuminate\Support\Carbon::parse($endsAt);
        $now = \Illuminate\Support\Carbon::now($end->getTimezone());
        $expired = $now->greaterThanOrEqualTo($end);
        $days = $expired ? -1 : (int) $now->copy()->startOfDay()->diffInDays($end->copy()->startOfDay());
    } else {
        $days = (int) $daysLeft;
        $expired = $days < 0;
    }

    $total = max(1, (int) $total);
    $state = match (true) {
        $expired => 'expired',
        $days === 0 => 'today',
        $days === 1 => 'tomorrow',
        default => 'days',
    };

    $tone = match (true) {
        $expired || $days === 0 => 'danger',
        $days <= (int) $warnAt => 'warning',
        default => 'accent',
    };

    $text = match ($state) {
        'expired' => $expiredMessage,
        'today' => $todayMessage,
        'tomorrow' => $tomorrowMessage,
        default => str_replace(':count', (string) $days, $message),
    };

    $dismissKey = is_string($dismissKey) && $dismissKey !== '' ? $dismissKey : null;
    $card = $variant === 'card';

    // The last day and an ended trial have no time to draw: a clock and the
    // message, not an empty ring with a nought in it.
    $ring = $days < 1 ? null : [
        'value' => min($days, $total),
        'max' => $total,
    ];

    $washes = [
        'accent' => 'border-accent/25 bg-accent-wash text-on-accent-tint',
        'warning' => 'border-warning/25 bg-warning-wash text-on-warning-tint',
        'danger' => 'border-danger/25 bg-danger-wash text-on-danger-tint',
    ];

    $ringClass = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';
@endphp

{{--
    The ring is a picture of the sentence beside it, so it is aria-hidden:
    the words say how long is left, and saying it twice is noise.
--}}
@if (! $card)
    <x-ds::announcement-bar
        :tone="$tone"
        :icon="false"
        :label="$label"
        :dismissKey="$dismissKey"
        :href="$href"
        :actionLabel="$actionLabel"
        :nonce="$nonce"
        :attributes="$attributes->merge(['data-ds-trial' => $state])"
    >
        <span class="inline-flex items-center gap-2">
            @if ($ring)
                <span class="inline-flex" aria-hidden="true">
                    <x-ds::progress variant="circle" size="sm" :tone="$tone" :value="$ring['value']" :max="$ring['max']" label="Trial time left" :hideLabel="true" />
                </span>
            @endif
            <span><span class="font-semibold">{{ $text }}</span>@if (trim((string) $slot) !== '') {{ $slot }}@endif</span>
        </span>
    </x-ds::announcement-bar>
@else
    @php
        /*
         * The card collapses the way the announcement bar does, through
         * dsDismiss and the same grid row, and only with a key: a trial
         * notice dismissed for one page load would be back on the next.
         */
        $root = $attributes->merge(array_filter([
            'class' => $dismissKey !== null
                ? 'grid grid-rows-[1fr] motion-safe:transition-[grid-template-rows,visibility] motion-safe:duration-dialog-leave motion-safe:ease-leave data-[ds-state=dismissed]:invisible data-[ds-state=dismissed]:grid-rows-[0fr]'
                : null,
            'data-ds-trial' => $state,
            'data-ds-dismissible' => $dismissKey !== null ? true : null,
            'x-data' => $dismissKey !== null
                ? (string) \Shipbytes\BladeUi\Support\Behaviour::data('dsDismiss', ['key' => $dismissKey])
                : null,
            'x-bind:data-ds-state' => $dismissKey !== null
                ? "typeof \$data.dsDismissed === 'boolean' ? (\$data.dsDismissed ? 'dismissed' : 'shown') : null"
                : null,
        ], fn ($v) => $v !== null));
    @endphp
    <div {{ $root }}>
        @if ($dismissKey !== null)
            {!! \Shipbytes\BladeUi\Support\Dismissal::script($dismissKey, $nonce) !!}
        @endif
        <div class="min-h-0 overflow-hidden">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-panel border p-4 {{ $washes[$tone] }}">
                @if ($ring)
                    <span class="grid shrink-0 place-items-center *:col-start-1 *:row-start-1" aria-hidden="true">
                        <x-ds::progress variant="circle" :tone="$tone" :value="$ring['value']" :max="$ring['max']" label="Trial time left" :hideLabel="true" />
                        <span class="text-section font-semibold tabular-nums">{{ $days }}</span>
                    </span>
                @else
                    <x-ds::icon name="clock" size="6" class="shrink-0" />
                @endif

                <div class="min-w-0 flex-1 basis-48">
                    <p class="text-body font-semibold">{{ $text }}</p>
                    @if (trim((string) $slot) !== '')
                        <div class="mt-0.5 text-body">{{ $slot }}</div>
                    @endif
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    @if ($href)
                        <x-ds::button :href="$href" size="sm">{{ $actionLabel }}</x-ds::button>
                    @endif
                    @if ($dismissKey !== null)
                        {{-- Invisible until dsDismiss has started, as the bar's is:
                             without the script it would do nothing. --}}
                        <button
                            type="button"
                            class="-me-1 shrink-0 rounded-chip p-1.5 opacity-70 invisible in-data-[ds-state]:visible motion-safe:transition-opacity motion-safe:duration-popover-enter motion-safe:ease-enter hover:opacity-100 {{ $ringClass }}"
                            aria-label="Dismiss"
                            data-ds-dismiss
                        >
                            <x-ds::icon name="x-mark" size="4" />
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
