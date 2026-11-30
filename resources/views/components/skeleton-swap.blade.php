@props([
    /** The content is ready. Server state: false renders the placeholder and aria-busy. */
    'loaded' => false,
    /**
     * A window event that shows the content in the browser, "report-ready".
     * Needs Alpine. Livewire's wire:loading and a bound aria-busy need neither
     * this nor any script: see docs/components/skeleton-swap.md.
     */
    'event' => null,
])

@php
    $event = $event !== null && $event !== '' ? (string) $event : null;
    if ($event !== null && ! preg_match('/^[A-Za-z][A-Za-z0-9:_-]*$/', $event)) {
        throw new \InvalidArgumentException(
            "ds::skeleton-swap's event \"{$event}\" is not an event name it can listen for: letters, digits, hyphens, colons and underscores, no dots (a dot is an Alpine modifier)."
        );
    }

    /*
     * Which face shows is read from aria-busy on the root, the attribute the
     * region needs for assistive technology anyway, so there is one state and
     * nothing to keep in step. Anything that sets or removes it flips the
     * faces: this view from `loaded`, Livewire's wire:loading.attr, an Alpine
     * binding, or the `event` handler below.
     *
     * Both faces sit in one grid cell, so the box is the size of the larger
     * from the first paint and does not jump on the swap. The hidden face is
     * `invisible` once its fade has run, which takes it out of the tab order,
     * the accessibility tree and find-in-page: content that is not there yet
     * cannot be reached, as inert would have it, from CSS alone.
     */
    $fade = 'col-start-1 row-start-1 min-w-0 motion-safe:transition-[opacity,visibility] motion-safe:duration-dialog-enter motion-safe:ease-enter';

    $root = $attributes->merge(array_filter([
        'class' => 'group/skeleton grid',
        'aria-busy' => $loaded ? null : 'true',
        'data-ds-skeleton-swap' => true,
        'x-data' => $event !== null ? '' : null,
        "x-on:{$event}.window" => $event !== null ? "\$el.removeAttribute('aria-busy')" : null,
    ], fn ($v) => $v !== null));
@endphp

<div {{ $root }}>
    {{-- aria-hidden as ds::skeleton is: a picture of content, not content. --}}
    <div class="{{ $fade }} invisible opacity-0 group-aria-busy/skeleton:visible group-aria-busy/skeleton:opacity-100" aria-hidden="true" data-ds-skeleton-placeholder>
        @isset($placeholder)
            {{ $placeholder }}
        @else
            <x-ds::skeleton />
        @endisset
    </div>

    <div class="{{ $fade }} group-aria-busy/skeleton:invisible group-aria-busy/skeleton:opacity-0" data-ds-skeleton-content>
        {{ $slot }}
    </div>
</div>
