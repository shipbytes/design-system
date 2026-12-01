{{--
    The props and the cookie are read in View/Components/Sidebar.php, which
    also hands the items inside their collapsed state through @aware.
--}}
@php
    // One element is the rail and the drawer: sticky in the page's row from
    // the breakpoint up, fixed and off-canvas below it while a script can
    // open it, and in the flow above the page when none can. Literal sets
    // per breakpoint, so a consumer's Tailwind sees every class.
    $breakpoints = [
        'sm' => [
            'root' => 'sm:sticky sm:top-0 sm:h-(--ds-sidebar-height,100dvh) sm:shrink-0 sm:w-(--ds-sidebar-width) sm:data-ds-sidebar-collapsed:w-(--ds-sidebar-rail-width) max-sm:[@media(scripting:enabled)]:fixed max-sm:[@media(scripting:enabled)]:inset-0 max-sm:[@media(scripting:enabled)]:z-50 max-sm:[@media(scripting:enabled)]:pointer-events-none',
            'panel' => 'sm:border-e max-sm:border-b max-sm:[@media(scripting:enabled)]:absolute max-sm:[@media(scripting:enabled)]:inset-y-0 max-sm:[@media(scripting:enabled)]:start-0 max-sm:[@media(scripting:enabled)]:w-[calc(100%-3rem)] max-sm:[@media(scripting:enabled)]:max-w-xs max-sm:[@media(scripting:enabled)]:border-e max-sm:[@media(scripting:enabled)]:border-b-0 max-sm:[@media(scripting:enabled)]:shadow-overlay max-sm:[@media(scripting:enabled)]:pointer-events-auto max-sm:[@media(scripting:enabled)]:-translate-x-full max-sm:[@media(scripting:enabled)]:rtl:translate-x-full max-sm:[@media(scripting:enabled)]:invisible',
            'backdrop' => 'hidden max-sm:[@media(scripting:enabled)]:block',
            'drawer' => 'hidden max-sm:[@media(scripting:enabled)]:flex',
            'rail' => 'max-sm:hidden',
        ],
        'md' => [
            'root' => 'md:sticky md:top-0 md:h-(--ds-sidebar-height,100dvh) md:shrink-0 md:w-(--ds-sidebar-width) md:data-ds-sidebar-collapsed:w-(--ds-sidebar-rail-width) max-md:[@media(scripting:enabled)]:fixed max-md:[@media(scripting:enabled)]:inset-0 max-md:[@media(scripting:enabled)]:z-50 max-md:[@media(scripting:enabled)]:pointer-events-none',
            'panel' => 'md:border-e max-md:border-b max-md:[@media(scripting:enabled)]:absolute max-md:[@media(scripting:enabled)]:inset-y-0 max-md:[@media(scripting:enabled)]:start-0 max-md:[@media(scripting:enabled)]:w-[calc(100%-3rem)] max-md:[@media(scripting:enabled)]:max-w-xs max-md:[@media(scripting:enabled)]:border-e max-md:[@media(scripting:enabled)]:border-b-0 max-md:[@media(scripting:enabled)]:shadow-overlay max-md:[@media(scripting:enabled)]:pointer-events-auto max-md:[@media(scripting:enabled)]:-translate-x-full max-md:[@media(scripting:enabled)]:rtl:translate-x-full max-md:[@media(scripting:enabled)]:invisible',
            'backdrop' => 'hidden max-md:[@media(scripting:enabled)]:block',
            'drawer' => 'hidden max-md:[@media(scripting:enabled)]:flex',
            'rail' => 'max-md:hidden',
        ],
        'lg' => [
            'root' => 'lg:sticky lg:top-0 lg:h-(--ds-sidebar-height,100dvh) lg:shrink-0 lg:w-(--ds-sidebar-width) lg:data-ds-sidebar-collapsed:w-(--ds-sidebar-rail-width) max-lg:[@media(scripting:enabled)]:fixed max-lg:[@media(scripting:enabled)]:inset-0 max-lg:[@media(scripting:enabled)]:z-50 max-lg:[@media(scripting:enabled)]:pointer-events-none',
            'panel' => 'lg:border-e max-lg:border-b max-lg:[@media(scripting:enabled)]:absolute max-lg:[@media(scripting:enabled)]:inset-y-0 max-lg:[@media(scripting:enabled)]:start-0 max-lg:[@media(scripting:enabled)]:w-[calc(100%-3rem)] max-lg:[@media(scripting:enabled)]:max-w-xs max-lg:[@media(scripting:enabled)]:border-e max-lg:[@media(scripting:enabled)]:border-b-0 max-lg:[@media(scripting:enabled)]:shadow-overlay max-lg:[@media(scripting:enabled)]:pointer-events-auto max-lg:[@media(scripting:enabled)]:-translate-x-full max-lg:[@media(scripting:enabled)]:rtl:translate-x-full max-lg:[@media(scripting:enabled)]:invisible',
            'backdrop' => 'hidden max-lg:[@media(scripting:enabled)]:block',
            'drawer' => 'hidden max-lg:[@media(scripting:enabled)]:flex',
            'rail' => 'max-lg:hidden',
        ],
        'xl' => [
            'root' => 'xl:sticky xl:top-0 xl:h-(--ds-sidebar-height,100dvh) xl:shrink-0 xl:w-(--ds-sidebar-width) xl:data-ds-sidebar-collapsed:w-(--ds-sidebar-rail-width) max-xl:[@media(scripting:enabled)]:fixed max-xl:[@media(scripting:enabled)]:inset-0 max-xl:[@media(scripting:enabled)]:z-50 max-xl:[@media(scripting:enabled)]:pointer-events-none',
            'panel' => 'xl:border-e max-xl:border-b max-xl:[@media(scripting:enabled)]:absolute max-xl:[@media(scripting:enabled)]:inset-y-0 max-xl:[@media(scripting:enabled)]:start-0 max-xl:[@media(scripting:enabled)]:w-[calc(100%-3rem)] max-xl:[@media(scripting:enabled)]:max-w-xs max-xl:[@media(scripting:enabled)]:border-e max-xl:[@media(scripting:enabled)]:border-b-0 max-xl:[@media(scripting:enabled)]:shadow-overlay max-xl:[@media(scripting:enabled)]:pointer-events-auto max-xl:[@media(scripting:enabled)]:-translate-x-full max-xl:[@media(scripting:enabled)]:rtl:translate-x-full max-xl:[@media(scripting:enabled)]:invisible',
            'backdrop' => 'hidden max-xl:[@media(scripting:enabled)]:block',
            'drawer' => 'hidden max-xl:[@media(scripting:enabled)]:flex',
            'rail' => 'max-xl:hidden',
        ],
        // A rail at every width: no drawer, no menu button.
        'none' => [
            'root' => 'sticky top-0 h-(--ds-sidebar-height,100dvh) shrink-0 w-(--ds-sidebar-width) data-ds-sidebar-collapsed:w-(--ds-sidebar-rail-width)',
            'panel' => 'border-e',
            'backdrop' => 'hidden',
            'drawer' => 'hidden',
            'rail' => '',
        ],
    ];
    $bp = $breakpoints[$drawerBelow ?: 'none'];

    $id = $attributes->get('id') ?? 'ds-sidebar';

    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsSidebar', array_filter([
        'collapsed' => $startsCollapsed,
        'cookie' => $collapsible ? $cookie : null,
    ], fn ($v) => $v !== null && $v !== false));

    // The modal's layer (partials/modal.php), as the drawer uses it: the
    // trap, Escape, focus in and back, the scroll lock and the overlay
    // stack. Only while open, so the rail beside the page is never a trap.
    $layer = \Shipbytes\BladeUi\Support\Modal::recipe();
    $focus = $layer['caught']($layer['focus']('dsSidebarOpen', '[data-ds-sidebar-panel]'));
    $escape = $layer['caught']($layer['escape']('dsSidebarOpen'));
    $trap = $layer['caught']('if (!dsSidebarOpen) return; $event.preventDefault(); '.trim($layer['trap']));

    // Visibility waits for the slide out to finish, but not in: at the
    // first frame of a transition from hidden it is still hidden, and focus
    // cannot move into it.
    $slide = 'motion-safe:transition-[translate,visibility] motion-safe:duration-slide-leave motion-safe:ease-leave data-ds-sidebar-open:translate-none data-ds-sidebar-open:visible data-ds-sidebar-open:motion-safe:transition-[translate] data-ds-sidebar-open:motion-safe:duration-slide-enter data-ds-sidebar-open:motion-safe:ease-enter';
    $fade = 'opacity-0 data-ds-sidebar-open:pointer-events-auto data-ds-sidebar-open:opacity-100 motion-safe:transition-opacity motion-safe:duration-slide-leave motion-safe:ease-leave data-ds-sidebar-open:motion-safe:duration-slide-enter data-ds-sidebar-open:motion-safe:ease-enter';
@endphp

<div
    x-data="{{ $state }}"
    x-effect="{{ $focus }}"
    x-on:keydown.escape.window="{{ $escape }}"
    x-bind:data-ds-sidebar-collapsed="collapsed"
    @if ($startsCollapsed) data-ds-sidebar-collapsed="true" @endif
    data-ds-sidebar
    style="--ds-sidebar-width: {{ $width }}; --ds-sidebar-rail-width: {{ $railWidth }}"
    {{ $attributes->except('id')->merge(['class' => $bp['root']]) }}
>
    <div
        x-bind:data-ds-sidebar-open="dsSidebarOpen"
        data-ds-sidebar-close
        class="absolute inset-0 bg-scrim {{ $fade }} {{ $bp['backdrop'] }}"
    ></div>

    <div
        id="{{ $id }}"
        data-ds-sidebar-panel
        x-bind:data-ds-sidebar-open="dsSidebarOpen"
        x-bind:role="dsSidebarOpen ? 'dialog' : null"
        x-bind:aria-modal="dsSidebarOpen ? 'true' : null"
        x-bind:aria-labelledby="dsSidebarOpen ? '{{ $id }}-title' : null"
        x-bind:tabindex="dsSidebarOpen ? -1 : null"
        x-on:keydown.tab="{{ $trap }}"
        class="relative flex h-full flex-col border-divider bg-surface outline-hidden {{ $layer['covered'] }} {{ $slide }} {{ $bp['panel'] }}"
    >
        {{-- The drawer's title bar, drawn only below the breakpoint with a script. --}}
        <div class="{{ $bp['drawer'] }} shrink-0 items-center justify-between gap-4 border-b border-divider px-5 py-4">
            <p id="{{ $id }}-title" class="text-title text-fg">{{ $menuLabel }}</p>
            <button
                type="button"
                data-ds-sidebar-close
                aria-label="Close"
                class="-my-1 -me-2 shrink-0 rounded-control p-2 text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring"
            >
                <x-ds::icon name="x-mark" size="5" />
            </button>
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-4 p-3">
            @isset ($header)
                <div {{ $header->attributes }}>{{ $header }}</div>
            @endisset

            {{-- Scrolls on its own, so the header and footer stay put. --}}
            <nav aria-label="{{ $label }}" class="-mx-1 flex min-h-0 flex-1 flex-col gap-0.5 overflow-y-auto px-1">
                {{ $slot }}
            </nav>

            @isset ($footer)
                <div {{ $footer->attributes }}>{{ $footer }}</div>
            @endisset

            @if ($collapsible)
                {{-- Pressed means folded. Hidden where it cannot work: the drawer, and no script. --}}
                <div class="{{ $bp['rail'] }} flex justify-end [@media(scripting:none)]:hidden">
                    <button
                        type="button"
                        data-ds-sidebar-collapse
                        aria-label="{{ $collapseLabel }}"
                        aria-pressed="{{ $startsCollapsed ? 'true' : 'false' }}"
                        x-bind:aria-pressed="collapsed ? 'true' : 'false'"
                        title="{{ $collapseLabel }}"
                        class="flex size-8 shrink-0 items-center justify-center rounded-control text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring"
                    >
                        <x-ds::icon-swap from="chevron-double-left" to="chevron-double-right" />
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
