@props([
    /** inline (in a page section) | card | gate (in place of locked content) */
    'variant' => 'card',
    /** What is being used up, as ds::usage-meter's label: "AI credits". */
    'label',
    /** How much has been used. */
    'used',
    /** The allowance. */
    'limit',
    /** The noun after the numbers: "credits". */
    'unit' => null,
    /** Percent of the limit at which usage counts as near it, as usage-meter's warnAt. */
    'warnAt' => 80,
    /** The plan to upgrade to. Names the primary action: "Upgrade to Pro". */
    'plan' => null,
    /** Where the upgrade happens. */
    'href' => null,
    /** The primary action's words. Defaults to "Upgrade to {plan}", or "Upgrade". */
    'actionLabel' => null,
    /** A second link, to compare plans. Shown only with an href. */
    'secondaryHref' => null,
    'secondaryLabel' => 'Compare plans',
    /** Short lines on what the plan adds, each drawn with a tick. */
    'benefits' => [],
    /** Headlines for each state. */
    'nearTitle' => 'You are close to your limit',
    'atTitle' => 'You have reached your limit',
    'overTitle' => 'You are over your limit',
    /** Heroicon name. */
    'icon' => 'sparkles',
    /**
     * A close control, for inline and card. A plain handler, as ds::alert's
     * is: no Alpine, no script. Dispatches `dismiss` before it goes.
     */
    'dismissible' => false,
])

@php
    $variant = in_array($variant, ['inline', 'card', 'gate'], true) ? $variant : 'card';

    $used = max(0.0, (float) $used);
    $limit = max(0.0, (float) $limit);

    /*
     * Three states from the numbers, the same way usage-meter colours its
     * bar: over is past the limit, at is on it, near is anything under,
     * since a host shows this only once the reader is getting close.
     */
    $state = match (true) {
        $used > $limit => 'over',
        $used >= $limit => 'at',
        default => 'near',
    };
    $title = ['near' => $nearTitle, 'at' => $atTitle, 'over' => $overTitle][$state];

    $actionLabel ??= $plan !== null && $plan !== '' ? "Upgrade to {$plan}" : 'Upgrade';
    $benefits = array_values(array_filter((array) $benefits, fn ($b) => $b !== null && $b !== ''));

    // Literal classes, so a consumer's scanner sees every one.
    $marks = [
        'near' => 'bg-warning-tint text-on-warning-tint',
        'at' => 'bg-danger-tint text-on-danger-tint',
        'over' => 'bg-danger-tint text-on-danger-tint',
    ];

    // A gate replaces content; dismissing it would leave a hole.
    $dismissible = $dismissible && $variant !== 'gate';
    $headingId = 'ds-upgrade-'.substr(md5($label.$title.$actionLabel), 0, 8);

    $shells = [
        'inline' => 'flex items-start gap-4 text-fg-body',
        'card' => 'flex items-start gap-4 rounded-panel border border-border-strong bg-surface p-5 text-fg-body sm:p-6',
        'gate' => 'flex w-full max-w-md items-start gap-4 rounded-panel border border-border-strong bg-surface p-5 text-fg-body shadow-float sm:p-6',
    ];
@endphp

@if ($variant === 'gate')
{{--
    The gate stands where locked content would be. That content is never
    rendered: the host leaves it out, and the dimmed placeholder (the
    `placeholder` slot, or a few still bars) only pictures that something is
    there. It is aria-hidden and inert, so nothing in it is read or reached.
--}}
<section {{ $attributes->merge(['class' => 'relative isolate grid min-h-72 place-items-center overflow-hidden rounded-panel border border-border bg-surface-sunken p-4 sm:p-6']) }} aria-labelledby="{{ $headingId }}" data-ds-upgrade-prompt="gate">
    <div class="pointer-events-none absolute inset-0 -z-10 p-6 opacity-50 blur-[2px] select-none" aria-hidden="true" inert>
        @isset($placeholder)
            {{ $placeholder }}
        @else
            <div class="flex flex-col gap-3">
                <div class="h-4 w-1/3 rounded-chip bg-fg/10"></div>
                <div class="h-24 rounded-control bg-fg/10"></div>
                <div class="h-3 rounded-chip bg-fg/10"></div>
                <div class="h-3 w-4/5 rounded-chip bg-fg/10"></div>
                <div class="h-3 w-3/5 rounded-chip bg-fg/10"></div>
            </div>
        @endisset
    </div>
    <div class="{{ $shells['gate'] }}">
@else
<section {{ $attributes->merge(['class' => $shells[$variant]]) }} aria-labelledby="{{ $headingId }}" data-ds-upgrade-prompt="{{ $variant }}">
@endif
        <span class="flex size-9 shrink-0 items-center justify-center rounded-control {{ $marks[$state] }}">
            <x-ds::icon :name="$icon" />
        </span>

        <div class="min-w-0 flex-1">
            <p id="{{ $headingId }}" class="text-section text-balance text-fg">{{ $title }}</p>
            @if (trim((string) $slot) !== '')
                <div class="mt-1 text-body text-fg-muted">{{ $slot }}</div>
            @endif

            <x-ds::usage-meter class="mt-4" :label="$label" :used="$used" :limit="$limit" :unit="$unit" :warnAt="$warnAt" />

            @if ($benefits)
                <ul class="mt-4 flex flex-col gap-1.5 text-body">
                    @foreach ($benefits as $benefit)
                        <li class="flex items-start gap-2">
                            <x-ds::icon name="check" variant="mini" size="4" class="mt-0.5 shrink-0 text-success" />
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($href || $secondaryHref)
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @if ($href)
                        <x-ds::button :href="$href" variant="primary" size="sm">{{ $actionLabel }}</x-ds::button>
                    @endif
                    @if ($secondaryHref)
                        <x-ds::button :href="$secondaryHref" variant="ghost" size="sm">{{ $secondaryLabel }}</x-ds::button>
                    @endif
                </div>
            @endif
        </div>

        @if ($dismissible)
            <button
                type="button"
                class="-m-1 shrink-0 rounded-chip p-1 text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring"
                aria-label="Dismiss"
                {{-- A plain handler, as the alert's: the prompt is the kind of
                     thing that lands in a page with no script. The event goes
                     first, from the root, so a host can remember the choice. --}}
                onclick="var p = this.closest('[data-ds-upgrade-prompt]'); p.dispatchEvent(new CustomEvent('dismiss', { bubbles: true })); p.remove()"
            >
                <x-ds::icon name="x-mark" size="4" />
            </button>
        @endif
@if ($variant === 'gate')
    </div>
</section>
@else
</section>
@endif
