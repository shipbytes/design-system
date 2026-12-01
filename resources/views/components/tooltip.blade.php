@props([
    /**
     * The tip. PLAIN TEXT, and short.
     *
     * A tooltip cannot hold anything interactive: it is not focusable, there is
     * no way for a pointer to travel into it reliably, and a keyboard reader has
     * no way in at all. A link inside one is unreachable for everybody who is not
     * using a mouse.
     */
    'text',
    /** top | bottom | left | right */
    'placement' => 'top',
    /**
     * Whether the tip describes its trigger (`aria-describedby`). False when
     * it repeats the trigger's accessible name, as an icon-only button's tip
     * showing its own label does: a description equal to the name is read
     * twice. A trigger whose `aria-label` is the tip is detected anyway.
     */
    'describe' => true,
])

@php
    // Closed set. Position and the centring transform belong together — split
    // apart, a placement change silently keeps the previous offset.
    $placements = [
        'top' => 'bottom-full left-1/2 mb-2 -translate-x-1/2',
        'bottom' => 'top-full left-1/2 mt-2 -translate-x-1/2',
        'left' => 'right-full top-1/2 mr-2 -translate-y-1/2',
        'right' => 'left-full top-1/2 ml-2 -translate-y-1/2',
    ];

    $placement = array_key_exists($placement, $placements) ? $placement : 'top';
    $position = $placements[$placement];

    // With the package's script, x-ds-anchor places the tip over these
    // classes: it flips to the opposite side when this one has no room,
    // shifts to stay on screen, and escapes a clipping ancestor. Without the
    // script, the classes place it, as in 1.x. The previous sibling is the
    // `contents` wrapper, measured by the trigger inside it.
    $anchor = "{ open: tipOpen, reference: \$el.previousElementSibling, placement: '{$placement}' }";

    $id = 'ds-tip-'.substr(md5($text.$placement.uniqid()), 0, 8);

    // The description goes on the element that takes focus, because that is
    // what a screen reader describes. Until 2.0 it sat on this component's
    // own `contents` wrapper, which nothing focuses, so no trigger was ever
    // described. The slot is markup the host wrote, so the first focusable
    // opening tag in it is found as text (quoted attribute values may hold
    // a closing angle bracket) and given the id, joined to any it already
    // names; with none focusable, the first element takes it.
    $trigger = (string) $slot;
    $tag = '<([a-zA-Z][\w-]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>';
    preg_match_all('/'.$tag.'/', $trigger, $tags, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
    $target = null;
    foreach ($tags as $t) {
        $name = strtolower($t[1][0]);
        $attrs = $t[2][0];
        $focusable = in_array($name, ['a', 'button', 'input', 'select', 'textarea', 'summary'], true)
            || preg_match('/\stabindex\s*=\s*["\']?(?!-)\d/', $attrs);
        if ($focusable) {
            $target = $t;
            break;
        }
    }
    $target ??= $tags[0] ?? null;

    if ($target !== null && $describe) {
        $attrs = $target[2][0];
        preg_match('/\saria-label\s*=\s*"([^"]*)"/', $attrs, $label);
        $repeats = isset($label[1]) && trim(html_entity_decode($label[1], ENT_QUOTES)) === trim($text);

        if (! $repeats) {
            $attrs = preg_match('/\saria-describedby\s*=\s*"([^"]*)"/', $attrs)
                ? preg_replace('/(\saria-describedby\s*=\s*")([^"]*)"/', '$1$2 '.$id.'"', $attrs, 1)
                : ' aria-describedby="'.$id.'"'.$attrs;
            $open = '<'.$target[1][0].$attrs.'>';
            $trigger = substr_replace($trigger, $open, $target[0][1], strlen($target[0][0]));
        }
    }
@endphp

{{--
    Hover AND focus, always both.

    A tip that only appears on hover does not exist for a keyboard, and the
    trigger is usually an icon-only button whose whole meaning is in the tip. The
    trigger keeps its own accessible name; this is aria-describedby, which is
    supplementary — a tooltip is never the only place the meaning lives.
--}}
<span
    x-data="{ tipOpen: false }"
    data-ds-tooltip
    @mouseenter="tipOpen = true"
    @mouseleave="tipOpen = false"
    @focusin="tipOpen = true"
    @focusout="tipOpen = false"
    {{-- WCAG 1.4.13: content shown on hover must be dismissible without moving
         the pointer. Escape is that, and it is the part everyone forgets. --}}
    @keydown.escape="tipOpen = false"
    {{ $attributes->merge(['class' => 'relative inline-flex h-fit']) }}
>
    <span class="contents">{!! $trigger !!}</span>

    <span
        x-show="tipOpen"
        x-cloak
        x-ds-anchor="{{ $anchor }}"
        x-transition:enter="motion-safe:transition motion-safe:duration-hint-enter motion-safe:ease-enter"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="motion-safe:transition motion-safe:duration-hint-leave motion-safe:ease-leave"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        id="{{ $id }}"
        role="tooltip"
        {{-- The tip must never eat the pointer: it sits over the trigger's edge,
             and a hover that lands on the tip instead of the button flickers. --}}
        class="pointer-events-none absolute {{ $position }} z-50 w-max max-w-56 rounded-control bg-surface-inverse px-2 py-1 text-meta text-on-inverse shadow-float"
    >{{ $text }}</span>
</span>
