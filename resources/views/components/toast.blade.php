@props([
    /** success | warning | danger | accent | neutral */
    'tone' => 'neutral',
    /** Bold first line. Omit for the single-line form. */
    'title' => null,
    /** Heroicon. Defaults to one that matches the tone. */
    'icon' => null,
    /** Alpine expression that removes this toast. Renders a close control. */
    'dismiss' => null,
    /**
     * Milliseconds before the toast goes by itself, drawn as a thin bar that
     * empties. Paused while the pointer or focus is in the toast and while
     * the page is hidden. With an action it is never under 5000 (WCAG 2.2.1).
     * Dispatches `timeout` at the end, then runs `dismiss`. Needs Alpine.
     */
    'duration' => null,
    /**
     * Words for a built-in action button, "Undo". A press dispatches
     * `action` from the toast, then runs `dismiss`. Needs Alpine. The
     * `action` slot is for anything else.
     */
    'actionLabel' => null,
    /**
     * A keyboard shortcut for the action, "mod+z", drawn as a key hint beside
     * it. A hint only: the host binds the key.
     */
    'shortcut' => null,
])

@php
    $tones = [
        'neutral' => ['icon' => 'information-circle', 'mark' => 'text-fg-muted'],
        'accent' => ['icon' => 'information-circle', 'mark' => 'text-accent'],
        'success' => ['icon' => 'check-circle', 'mark' => 'text-success'],
        'warning' => ['icon' => 'exclamation-triangle', 'mark' => 'text-warning'],
        'danger' => ['icon' => 'exclamation-circle', 'mark' => 'text-danger'],
    ];

    $t = $tones[$tone] ?? $tones['neutral'];

    $shell = 'pointer-events-auto flex w-full items-start gap-3 rounded-control border '
        .'border-border bg-surface p-3.5 shadow-float';

    $actionLabel = $actionLabel !== null && $actionLabel !== '' ? (string) $actionLabel : null;
    $hasAction = $actionLabel !== null || isset($action);

    /*
     * WCAG 2.2.1: an action that times out has to leave enough time to reach
     * it. Five seconds is the floor with one, and the pauses on hover, focus
     * and a hidden page give the rest; without one the host's number stands.
     */
    $duration = is_numeric($duration) && (int) $duration > 0
        ? ($hasAction ? max(5000, (int) $duration) : (int) $duration)
        : null;

    /*
     * Everything below is only for the new props, so a toast without them
     * merges exactly the class it always did (ToastUnchangedTest). merge()
     * escapes its defaults itself; a bag built here does not escape on the
     * way out, so the button's handler goes through e() first (CLAUDE.md).
     */
    $self = "\$el.closest('[data-ds-toast]')";
    $remove = $dismiss !== null && $dismiss !== '' ? (string) $dismiss : "{$self}.remove()";
    $defaults = ['class' => $shell];

    if ($duration !== null || $actionLabel !== null) {
        // x-data so a toast rendered with no Alpine scope around it still runs
        // its handlers; an empty scope hides nothing of the host's.
        $defaults = [
            'class' => $shell.($duration !== null ? ' relative overflow-hidden' : ''),
            'x-data' => '',
            'data-ds-toast' => '',
        ];
    }

    if ($duration !== null) {
        $defaults += [
            'data-ds-countdown-scope' => '',
            // A hidden tab's animations keep their clock, so the time is
            // paused by hand while the page is out of sight.
            'x-on:visibilitychange.document' => "\$el.toggleAttribute('data-ds-paused', document.hidden)",
            // data-ds-settled: once the action has been pressed, a countdown
            // ending during the host's dismissal is not a timeout.
            'x-on:animationend' => "if (\$event.target.hasAttribute('data-ds-countdown') && ! \$el.hasAttribute('data-ds-settled')) { \$el.setAttribute('data-ds-settled', ''); \$dispatch('timeout'); {$remove} }",
        ];
    }

    /*
     * The timer itself: the toast goes on this bar's animationend (see
     * theme.css). Invisible under reduced motion, still counting. Written
     * from here, on the line of the last @endif, so a toast without a
     * duration prints not even a blank line more.
     */
    $countdown = $duration === null ? '' : new \Illuminate\Support\HtmlString(
        "\n    <span class=\"pointer-events-none absolute inset-x-0 bottom-0 h-0.5 bg-current opacity-60 motion-reduce:invisible {$t['mark']}\" "
        ."style=\"--ds-countdown-duration: {$duration}ms\" data-ds-countdown aria-hidden=\"true\"></span>\n"
    );

    $actionButton = $actionLabel === null ? null : new \Illuminate\View\ComponentAttributeBag([
        'x-on:click' => e("{$self}.setAttribute('data-ds-settled', ''); \$dispatch('action'); {$remove}"),
    ]);
@endphp

{{--
    A toast is `surface` with a border, NOT a tinted wash like the alert.

    It floats over arbitrary content instead of sitting in the flow, so it has to
    paint an opaque ground and draw its own edge — a wash over an unknown
    background is unreadable at the one moment it matters. The tone lives in the
    icon alone, which is enough at this size and keeps four toasts stacked
    together from turning into a colour chart.
--}}
<div
    {{ $attributes->merge($defaults) }}
    role="status"
>
    <x-ds::icon :name="$icon ?? $t['icon']" size="5" class="mt-px shrink-0 {{ $t['mark'] }}" />

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="text-body font-semibold text-fg">{{ $title }}</p>
            <div class="mt-0.5 text-body text-fg-muted">{{ $slot }}</div>
        @else
            <div class="text-body text-fg-body">{{ $slot }}</div>
        @endif

        @if ($actionLabel !== null || ($shortcut !== null && isset($action)))
            <div class="mt-2 flex items-center gap-2">
                @if ($actionLabel !== null)
                    <x-ds::button variant="ghost" size="sm" :attributes="$actionButton">{{ $actionLabel }}</x-ds::button>
                @endif
                {{ $action ?? '' }}
                @if ($shortcut !== null && $shortcut !== '')
                    <x-ds::kbd :shortcut="$shortcut" class="text-meta" />
                @endif
            </div>
        @elseif (isset($action))
            <div class="mt-2 flex items-center gap-2">{{ $action }}</div>
        @endif
    </div>

    @if ($dismiss)
        <button
            type="button"
            @click="{{ $dismiss }}"
            class="-m-1 shrink-0 rounded-chip p-1 text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring"
            aria-label="Dismiss"
        >
            <x-ds::icon name="x-mark" size="4" />
        </button>
    @endif{!! $countdown !!}</div>
