@props([
    /** horizontal | vertical. A vertical one stretches to the height of the flex row it sits in. */
    'orientation' => 'horizontal',
    /** A word in the middle of the line: "or". Read as text, as written. */
    'label' => null,
    /**
     * Most dividers only space things out, and a screen reader announcing
     * "separator" between two paragraphs is noise, so by default it is
     * hidden from them. False when the line itself means something, as in a
     * menu or a toolbar between groups: then it is role="separator".
     */
    'decorative' => true,
])

@php
    $vertical = $orientation === 'vertical';

    // A labelled divider is the label, read once, with a line either side
    // that nobody needs read: the word carries the meaning, not the role.
    $semantic = ! $decorative && blank($label);
@endphp

@if (filled($label))
    <div {{ $attributes->class([
        'flex items-center gap-3 text-meta text-fg-muted',
        'flex-col self-stretch' => $vertical,
    ]) }}>
        <span aria-hidden="true" @class(['bg-divider', 'h-px flex-1' => ! $vertical, 'w-px flex-1' => $vertical])></span>
        <span class="shrink-0">{{ $label }}</span>
        <span aria-hidden="true" @class(['bg-divider', 'h-px flex-1' => ! $vertical, 'w-px flex-1' => $vertical])></span>
    </div>
@else
    <div
        @if ($semantic)
            role="separator"
            @if ($vertical) aria-orientation="vertical" @endif
        @else
            aria-hidden="true"
        @endif
        {{ $attributes->class([
            'shrink-0 bg-divider',
            'h-px w-full' => ! $vertical,
            'w-px self-stretch' => $vertical,
        ]) }}
    ></div>
@endif
