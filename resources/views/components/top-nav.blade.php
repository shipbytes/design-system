@props([
    /** The `nav` landmark's name. A page with a sidebar too has two. */
    'label' => 'Main',
    /** Stay at the top of the window as the page scrolls. */
    'sticky' => false,
    /** A rule under the bar. */
    'bordered' => true,
    /** full | wide | narrow: how far the bar's contents spread (none, 80rem, 64rem), centred. The ground always runs edge to edge. */
    'container' => 'full',
    /**
     * sm | md | lg | xl, or null for never: below that width of the BAR
     * (40, 48, 64, 80rem; a container query, not the window) the items move
     * into a drawer opened by a menu button. Needs Alpine; without it the
     * items wrap onto a second row.
     */
    'collapseAt' => 'md',
    /** The menu button's name, and the drawer's title. */
    'menuLabel' => 'Menu',
    /** The id of the page's main content: renders a "Skip to content" link first, shown on focus. */
    'skipTo' => null,
    'skipLabel' => 'Skip to content',
])

@php
    $widths = ['full' => '', 'wide' => 'mx-auto max-w-7xl', 'narrow' => 'mx-auto max-w-5xl'];
    $width = $widths[$container] ?? '';

    // Closed sets of literal classes, so a consumer's Tailwind can see them.
    // The items hide and the button shows only once Alpine has marked the
    // header (data-ds-menu): without it nothing could open the drawer, and
    // the items wrap instead.
    $collapses = [
        'sm' => ['group-data-[ds-menu]/topnav:@max-[40rem]/topnav:hidden', 'group-data-[ds-menu]/topnav:@max-[40rem]/topnav:inline-flex'],
        'md' => ['group-data-[ds-menu]/topnav:@max-[48rem]/topnav:hidden', 'group-data-[ds-menu]/topnav:@max-[48rem]/topnav:inline-flex'],
        'lg' => ['group-data-[ds-menu]/topnav:@max-[64rem]/topnav:hidden', 'group-data-[ds-menu]/topnav:@max-[64rem]/topnav:inline-flex'],
        'xl' => ['group-data-[ds-menu]/topnav:@max-[80rem]/topnav:hidden', 'group-data-[ds-menu]/topnav:@max-[80rem]/topnav:inline-flex'],
    ];
    $collapse = $collapses[$collapseAt] ?? null;

    $header = implode(' ', array_filter([
        'group/topnav relative bg-surface text-fg-body',
        $sticky ? 'sticky top-0 z-40' : null,
        $bordered ? 'border-b border-divider' : null,
    ]));
@endphp

<header
    @if ($collapse) x-data="{ dsMenuOpen: false }" x-init="$el.setAttribute('data-ds-menu', '')" @endif
    {{ $attributes->class($header) }}
>
    @if ($skipTo)
        <a href="#{{ $skipTo }}" class="sr-only rounded-control bg-surface px-3 py-2 text-body font-medium text-fg shadow-float focus:not-sr-only focus:absolute focus:start-4 focus:top-2 focus:z-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $skipLabel }}</a>
    @endif

    {{-- The container is this bar and not the header: a size container is
         also a layout container, the containing block of anything fixed
         inside it, and the drawer below must cover the window. --}}
    <div class="@container/topnav">
        <div class="flex min-h-14 flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 {{ $width }}">
            @if ($collapse)
                <button
                    type="button"
                    @click="dsMenuOpen = true"
                    :aria-expanded="dsMenuOpen"
                    aria-haspopup="dialog"
                    class="-ms-2 hidden size-9 items-center justify-center rounded-control text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter {{ $collapse[1] }}"
                >
                    <x-ds::icon name="bars-3" size="5" />
                    <span class="sr-only">{{ $menuLabel }}</span>
                </button>
            @endif

            @isset($brand)
                <div class="flex shrink-0 items-center gap-2">{{ $brand }}</div>
            @endisset

            <nav aria-label="{{ $label }}" class="min-w-0 flex-1 {{ $collapse[0] ?? '' }}">
                <ul class="flex flex-wrap items-center gap-1">
                    {{ $slot }}
                </ul>
            </nav>

            @isset($actions)
                <div class="ms-auto flex shrink-0 items-center gap-1">{{ $actions }}</div>
            @endisset
        </div>
    </div>

    @if ($collapse)
        <x-ds::drawer open="dsMenuOpen" :title="$menuLabel" side="left" size="sm">
            {{-- Drawn only while open, so the items are never in the page
                 twice for an id, a wire:key or a screen reader to trip on. --}}
            <template x-if="dsMenuOpen">
                <nav aria-label="{{ $label }}" @click="if ($event.target.closest('a[href]')) dsMenuOpen = false">
                    <ul class="flex flex-col gap-1" data-ds-top-nav-menu>
                        {{ $slot }}
                    </ul>
                </nav>
            </template>
        </x-ds::drawer>
    @endif
</header>
