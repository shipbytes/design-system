@props([
    /** Image URL. Without one, the initials are the avatar. */
    'src' => null,
    /** The person or thing. Supplies both the initials and the accessible name. */
    'name' => null,
    /**
     * The letters to show instead of the two taken from `name`: a team that
     * goes by "AC", a person known by one initial. Shown as given, upper-cased.
     */
    'initials' => null,
    /** xs | sm | md | lg | xl (64px, for a profile page and ds::avatar-upload) */
    'size' => 'md',
    /**
     * Square instead of round. For a company or a project — a circle reads as a
     * person, and a logo in a circle gets its corners eaten.
     */
    'square' => false,
    /**
     * The avatar repeats a name written next to it, so it says nothing new.
     * Hides it from assistive technology instead of announcing the name twice.
     */
    'decorative' => false,
    /**
     * online | away | busy | offline: a dot on the corner, each its own
     * shape as well as colour, and the word for a screen reader. Left out,
     * the avatar renders exactly as before it existed (AvatarUnchangedTest).
     */
    'status' => null,
])

@php
    // A CLOSED set, so these are literal class strings a scanner can read.
    // "size-{$size}" would be invisible to Tailwind — see specs/icon.md.
    $sizes = [
        'xs' => 'size-6 text-[0.625rem]',
        'sm' => 'size-8 text-meta',
        'md' => 'size-10 text-body',
        'lg' => 'size-12 text-section',
        'xl' => 'size-16 text-title',
    ];

    $box = $sizes[$size] ?? $sizes['md'];

    /*
     * Two initials, from the first and last word.
     *
     * mb_* throughout: `strtoupper` corrupts a multi-byte first letter, and a
     * name is the single most likely place in an interface to meet one. It also
     * takes the first GRAPHEME rather than the first byte, so an emoji or an
     * accented letter survives.
     */
    $given = $initials;
    $initials = '';

    if ($name !== null && trim($name) !== '') {
        $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';
        $initials = mb_strtoupper($first.$last);
    }

    if ($given !== null && trim((string) $given) !== '') {
        $initials = mb_strtoupper(trim((string) $given));
    }

    $shape = $square ? 'rounded-control' : 'rounded-full';

    $statuses = [
        'online' => ['Online', 'bg-success'],
        // Half full: the colour is not the only thing telling away from online.
        'away' => ['Away', 'border-2 border-warning bg-[linear-gradient(to_top,var(--color-warning)_50%,var(--color-surface)_50%)]'],
        // A bar across, as a no-entry sign.
        'busy' => ['Busy', 'bg-danger before:absolute before:inset-x-[22%] before:top-1/2 before:h-[2px] before:-translate-y-1/2 before:rounded-full before:bg-surface'],
        'offline' => ['Offline', 'border-2 border-fg-subtle bg-surface'],
    ];
    $status = $status !== null && isset($statuses[$status]) ? $status : null;
    $dots = ['xs' => 'size-2', 'sm' => 'size-2.5', 'md' => 'size-3', 'lg' => 'size-3.5', 'xl' => 'size-4'];

    $classes = implode(' ', [
        'inline-flex shrink-0 items-center justify-center overflow-hidden',
        'bg-neutral-tint font-medium text-on-neutral-tint select-none',
        $shape,
        $box,
    ]);
@endphp

@if ($status !== null)
{{-- The dot sits outside the avatar's clipped box, in a wrapper, so a round
     avatar does not cut it. --}}
<span class="relative inline-flex shrink-0 align-middle" data-ds-status="{{ $status }}" @if ($decorative || $name === null) aria-hidden="true" @endif>
@endif
<span
    {{ $attributes->merge(['class' => $classes]) }}
    @if ($decorative || $name === null) aria-hidden="true" @endif
>
    @if ($src)
        {{-- object-cover, not contain: a portrait cropped to a circle is the
             point, and contain letterboxes it against the tint. --}}
        <img
            src="{{ $src }}"
            alt="{{ $decorative ? '' : ($name ?? '') }}"
            class="size-full object-cover"
            loading="lazy"
            decoding="async"
        />
    @elseif ($initials !== '')
        {{-- The tracking is negative on purpose: two capitals at these sizes sit
             visibly right of centre with default letter-spacing, because the
             trailing side bearing is not balanced by anything. --}}
        <span class="-tracking-[0.02em]">{{ $initials }}</span>
    @else
        {{-- No image and no name. A blank circle is a bug the reader cannot
             report, so it renders the placeholder mark instead. --}}
        <x-ds::icon name="user" variant="mini" size="4" class="text-fg-subtle" />
    @endif
</span>
@if ($status !== null)
<span aria-hidden="true" class="absolute end-0 bottom-0 rounded-full ring-2 ring-surface {{ $dots[$size] ?? $dots['md'] }} {{ $statuses[$status][1] }}"></span>
<span class="sr-only">{{ $statuses[$status][0] }}</span>
</span>
@endif
