@props([
    /** The element it renders as: span, p, div, strong, small, h2 to h4, li, dt or dd. */
    'as' => 'span',
])

@php
    // A closed set, so a typo is a span rather than an unknown element.
    $tag = in_array($as, ['span', 'p', 'div', 'strong', 'small', 'h2', 'h3', 'h4', 'li', 'dt', 'dd'], true) ? $as : 'span';
@endphp

{{--
    Words with a light band sweeping across them: "Thinking…", "Generating…".
    The utility is behind motion-safe:, so with reduced motion this is the
    muted text, still, and the words carry the state either way. No role: it
    says nothing new on its own. The host pairs it with a status region (see
    docs/components/shimmer.md).
--}}
<{{ $tag }} {{ $attributes->merge(['class' => 'text-fg-muted motion-safe:shimmer']) }}>{{ $slot }}</{{ $tag }}>
