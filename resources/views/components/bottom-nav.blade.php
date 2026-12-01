@props([
    /** Hide the bar entirely — the studio supplies its own action bar. */
    'hidden' => false,
    /**
     * The nav landmark's name. Two navs on a page need two names: beside a
     * sidebar (whose nav is "Primary"), call this one "Shortcuts". An
     * `aria-label` attribute is read as this, never printed twice.
     */
    'label' => 'Primary',
])

@php
    $label = $attributes->get('aria-label', $label);
@endphp

{{--
    Fixed to the bottom below the lg breakpoint. `safe-area-bottom` is not
    decoration: without it the bar sits under the home indicator on a notched
    phone and the last few pixels of every tab are untappable.

    The page reserves room for this with padding, not margin — a fixed bar
    cannot push content, so the shell pads its content area instead.
--}}
<nav
    {{ $attributes->except('aria-label')->class([
        'fixed inset-x-0 bottom-0 z-40 border-t border-border-strong bg-surface lg:hidden safe-area-bottom',
        'hidden' => $hidden,
    ]) }}
    aria-label="{{ $label }}"
>
    <div class="flex h-16 items-center justify-around px-2">
        {{ $slot }}
    </div>
</nav>
