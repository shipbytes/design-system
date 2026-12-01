@props([
    /** spinner | dots | bars | pulse | morph */
    'variant' => 'spinner',
    /** sm | md | lg: 16, 24 and 40px. */
    'size' => 'md',
    /** neutral | accent | success | warning | danger */
    'tone' => 'neutral',
    /** What is loading. Read by a screen reader, never shown. */
    'label' => 'Loading',
])

@php
    $variant = in_array($variant, ['spinner', 'dots', 'bars', 'pulse', 'morph'], true) ? $variant : 'spinner';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';

    // Closed sets of literal classes, so a consumer's scanner sees every one.
    $boxes = ['sm' => 'size-4', 'md' => 'size-6', 'lg' => 'size-10'];
    $tones = [
        'neutral' => 'text-fg-muted',
        'accent' => 'text-accent',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ];
    $toneClass = $tones[$tone] ?? $tones['neutral'];

    /*
     * Every part is drawn in currentColor, so the tone is one text colour on
     * the root. Each variant's parts carry a static look of their own (three
     * strengths, three heights) which the motion-safe animation overrides
     * while it runs: with reduced motion the loader still reads as busy,
     * and is never a frame stopped halfway.
     */
    $motion = [
        'spinner' => '',
        'dots' => 'motion-safe:loader-dots',
        'bars' => 'motion-safe:loader-bars',
        'pulse' => 'motion-safe:loader-pulse',
        'morph' => '',
    ][$variant];
@endphp

{{--
    role=status, so a loader that appears after the page has loaded is
    announced by its words; the drawing is aria-hidden. A loader that is on
    the page from the start is read where it sits.
--}}
<span
    {{ $attributes->merge(['class' => "inline-flex shrink-0 align-middle {$toneClass}"]) }}
    role="status"
    data-ds-loader="{{ $variant }}"
>
    @if ($variant === 'spinner')
        {{-- The button's spinner, at three sizes. With reduced motion a dashed
             ring, as an indeterminate progress circle draws, rather than an
             arc that looks stuck. --}}
        <svg class="{{ $boxes[$size] }} motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3a9 9 0 1 0 9 9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="motion-reduce:hidden" />
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" stroke-dasharray="3 3.07" class="hidden motion-reduce:inline" />
        </svg>
    @elseif ($variant === 'dots')
        <span class="{{ $boxes[$size] }} inline-flex items-center justify-between px-[8%] {{ $motion }}" aria-hidden="true">
            <span class="size-[22%] rounded-full bg-current opacity-30"></span>
            <span class="size-[22%] rounded-full bg-current opacity-60"></span>
            <span class="size-[22%] rounded-full bg-current"></span>
        </span>
    @elseif ($variant === 'bars')
        <span class="{{ $boxes[$size] }} inline-flex items-center justify-between px-[12%] py-[12%] {{ $motion }}" aria-hidden="true">
            <span class="h-full w-[18%] rounded-full bg-current scale-y-50"></span>
            <span class="h-full w-[18%] rounded-full bg-current"></span>
            <span class="h-full w-[18%] rounded-full bg-current scale-y-70"></span>
        </span>
    @elseif ($variant === 'pulse')
        {{-- A dot and a ring around it. The ring grows and fades from the dot;
             still, it is a faint ring at its full size. --}}
        <span class="{{ $boxes[$size] }} relative inline-grid place-items-center {{ $motion }}" aria-hidden="true">
            <span class="absolute inset-0 rounded-full border-2 border-current opacity-30" data-ds-loader-ring></span>
            <span class="size-[40%] rounded-full bg-current"></span>
        </span>
    @else
        <span class="{{ $boxes[$size] }} inline-grid place-items-center" aria-hidden="true">
            <span class="size-[62%] rounded-[8%] bg-current motion-safe:loader-morph motion-reduce:hidden"></span>
            {{-- Still: the three shapes it passes through, in a row, fading in
                 order, which reads as a sequence rather than one shape.
                 Square by aspect ratio: a percentage height has nothing to
                 resolve against in a row of no set height, and drew nothing. --}}
            <span class="hidden w-full items-center justify-between motion-reduce:flex">
                <span class="aspect-square w-[26%] rounded-[8%] bg-current opacity-30"></span>
                <span class="aspect-square w-[26%] rounded-full bg-current opacity-60"></span>
                <span class="aspect-square w-[26%] rounded-[28%] bg-current"></span>
            </span>
        </span>
    @endif

    <span class="sr-only">{{ $label }}</span>
</span>
