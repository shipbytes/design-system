@props([
    /** What the host calls this notification: sent back as the detail of `read` and `dismiss`. */
    'id' => null,
    'title',
    /** When: a date or ISO 8601 string, shown relative with the full date as its title, or the host's own words. */
    'time' => null,
    /** The machine-readable time, when `time` is words. */
    'datetime' => null,
    /** Not yet read: a dot, "Unread" for assistive technology, and a Mark as read button. */
    'unread' => false,
    /** The whole row goes here. Buttons in it stay their own targets. */
    'href' => null,
    /** Heroicon name in a tinted tile, when there is no `avatar` slot. */
    'icon' => null,
    /** neutral | accent | success | warning | danger: the tile's tint. */
    'tone' => 'neutral',
    /** A Dismiss (✕) button. */
    'dismissible' => false,
    'readLabel' => 'Mark as read',
    'dismissLabel' => 'Dismiss',
    'unreadLabel' => 'Unread',
])

@php
    $when = \Shipbytes\BladeUi\Support\Moment::of($time, $datetime, 'relative');

    $tiles = [
        'neutral' => 'bg-neutral-tint text-on-neutral-tint',
        'accent' => 'bg-accent-tint text-on-accent-tint',
        'success' => 'bg-success-tint text-on-success-tint',
        'warning' => 'bg-warning-tint text-on-warning-tint',
        'danger' => 'bg-danger-tint text-on-danger-tint',
    ];
    $tile = $tiles[$tone] ?? $tiles['neutral'];

    $detail = json_encode(['id' => $id]);
    $controls = $unread || $dismissible;
    $state = $controls ? \Shipbytes\BladeUi\Support\Behaviour::data('dsEmit') : null;

    $control = 'relative z-10 grid size-7 shrink-0 cursor-pointer place-items-center rounded-control text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter';
@endphp

{{--
    The stretched link: the title is the one link, and its ::after covers
    the row, so a press anywhere on it follows the link. The actions and the
    row's own buttons sit above that layer (relative z-10) and stay their
    own targets: nothing interactive is nested in the link. The row draws
    the link's focus ring, since the link's own box is only its title.
--}}
<li
    @if ($state) x-data="{{ $state }}" @endif
    data-ds-notification
    @if ($unread) data-unread @endif
    {{ $attributes->class([
        'relative flex gap-3 px-4 py-3 text-body motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'has-[[data-ds-notification-link]:focus-visible]:outline-2 has-[[data-ds-notification-link]:focus-visible]:-outline-offset-2 has-[[data-ds-notification-link]:focus-visible]:outline-focus-ring',
        'hover:bg-surface-subtle' => (bool) $href,
        'bg-accent-wash/40' => $unread,
    ]) }}
>
    <div class="shrink-0">
        @isset($avatar)
            {{ $avatar }}
        @else
            <span class="flex size-9 items-center justify-center rounded-full {{ $tile }}">
                <x-ds::icon :name="$icon ?? 'bell'" size="4" />
            </span>
        @endisset
    </div>

    <div class="min-w-0 flex-1">
        <div class="flex items-baseline gap-2">
            @if ($href)
                <a href="{{ $href }}" data-ds-notification-link class="min-w-0 flex-1 font-medium text-fg outline-hidden after:absolute after:inset-0">@if ($unread)<span class="sr-only">{{ $unreadLabel }}: </span>@endif{{ $title }}</a>
            @else
                <p class="min-w-0 flex-1 font-medium text-fg">@if ($unread)<span class="sr-only">{{ $unreadLabel }}: </span>@endif{{ $title }}</p>
            @endif

            @if ($when)
                @if ($when['datetime'] !== null && $when['datetime'] !== '')
                    <time datetime="{{ $when['datetime'] }}" @if ($when['title']) title="{{ $when['title'] }}" @endif class="shrink-0 text-meta tabular-nums text-fg-muted">{{ $when['text'] }}</time>
                @else
                    <span class="shrink-0 text-meta text-fg-muted">{{ $when['text'] }}</span>
                @endif
            @endif

            @if ($unread)
                <span class="size-2 shrink-0 self-center rounded-full bg-accent" aria-hidden="true"></span>
            @endif
        </div>

        @if (trim((string) $slot) !== '')
            <div class="mt-0.5 text-body text-fg-muted">{{ $slot }}</div>
        @endif

        @isset($actions)
            <div class="relative z-10 mt-2 flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if ($controls)
        <div class="-me-1 flex shrink-0 items-start gap-0.5">
            @if ($unread)
                <button type="button" data-ds-emit="read" data-ds-emit-detail="{{ $detail }}" aria-label="{{ $readLabel }}: {{ $title }}" title="{{ $readLabel }}" class="{{ $control }}">
                    <x-ds::icon name="check" size="4" />
                </button>
            @endif
            @if ($dismissible)
                <button type="button" data-ds-emit="dismiss" data-ds-emit-detail="{{ $detail }}" aria-label="{{ $dismissLabel }}: {{ $title }}" title="{{ $dismissLabel }}" class="{{ $control }}">
                    <x-ds::icon name="x-mark" size="4" />
                </button>
            @endif
        </div>
    @endif
</li>
