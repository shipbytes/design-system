@props([
    /** Where it goes. Required: a link with nowhere to go is a button. */
    'href' => null,
    /**
     * default | muted | danger. default is the accent, for a link in running
     * text; muted the body colour, for the quiet ones (Terms, Privacy, "Back
     * to sign in"); danger for a link that leads to something destructive
     * ("Delete the workspace instead"). Each is 4.5:1 on every surface.
     */
    'variant' => 'default',
    /** Leave out to take the text size around it; sm | md to set one. */
    'size' => null,
    /** Opens in a new tab: rel="noopener noreferrer", an arrow, and the words below for a screen reader. */
    'external' => false,
    /** With `external`: what a screen reader hears after the link's text. */
    'externalLabel' => '(opens in a new tab)',
])

@php
    if (blank($href)) {
        throw new \InvalidArgumentException(
            'ds::link needs an `href`. Something that does an action rather than going somewhere is a ds::button.'
        );
    }

    // `danger` rests on the tint's text colour, not `danger`: red-600 is
    // 4.33:1 on the app's ground (surface-sunken), under AA. The same goes
    // for `muted` and fg-muted (4.39:1), so it is the body colour; the
    // underline is what says "link", not the shade.
    $variants = [
        'default' => 'text-accent hover:text-accent-hover',
        'muted' => 'text-fg-body hover:text-fg',
        'danger' => 'text-on-danger-tint',
    ];
    $sizes = ['sm' => 'text-meta', 'md' => 'text-body'];

    $classes = implode(' ', array_filter([
        'rounded-chip font-medium underline decoration-current/40 decoration-1 underline-offset-2 hover:decoration-current motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring',
        $variants[$variant] ?? $variants['default'],
        $sizes[$size] ?? null,
    ]));

    // Nothing printed before the element or after it, and no newline at the
    // end of this file: a link sits in running text, where either would be a
    // space before the full stop.
@endphp
<a
    href="{{ $href }}"
    {{ $attributes->merge(array_filter(['class' => $classes, 'target' => $external ? '_blank' : null, 'rel' => $external ? 'noopener noreferrer' : null])) }}
>{{ $slot }}@if ($external)<x-ds::icon name="arrow-top-right-on-square" variant="micro" size="3.5" class="ms-0.5 inline align-[-0.125em]" /><span class="sr-only"> {{ $externalLabel }}</span>@endif</a>