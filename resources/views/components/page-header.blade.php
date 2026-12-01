@props([
    /** The page's name: its h1. */
    'title',
    /** h1 | h2 | h3: a header inside a page that already has its h1 (a settings section) takes h2. */
    'as' => 'h1',
    /** One line under the title. The `description` slot takes markup. */
    'description' => null,
    /** A back link above the title, for a detail page or a phone, where the breadcrumb is too long. */
    'backHref' => null,
    'backLabel' => 'Back',
    /**
     * Secondary actions, as data: each ['label' => …, 'href' => …] or
     * ['label' => …, 'attributes' => ['wire:click' => 'export']], with
     * optional 'icon' and 'tone' => 'danger'. Drawn as secondary buttons
     * before the `actions` slot; with `collapseActions`, folded into a
     * "More" menu when the header is narrow.
     */
    'secondary' => [],
    /** Fold `secondary` into a More menu below 36rem (`@xl`) of header width. Without it they wrap. */
    'collapseActions' => false,
    'moreLabel' => 'More actions',
    /** One line, cut with an ellipsis; the full title stays in the heading for assistive technology and in a tooltip. */
    'truncate' => false,
    /**
     * Stay at the top of the scroll area, on the app's ground (surface-sunken),
     * below `stickyOffset`, or the `--ds-sticky-offset` a shell sets for the
     * bar above the page (0 without either).
     */
    'sticky' => false,
    /** With `sticky`: how far from the top it sticks, a CSS length: "3.5rem" under a 3.5rem shell bar. */
    'stickyOffset' => null,
    /** A rule under the header. A `tabs` slot draws its own. */
    'bordered' => false,
])

@php
    $level = in_array($as, ['h1', 'h2', 'h3'], true) ? $as : 'h1';
    // text-heading is every page title in the system (tokens/typography.json).
    $sizes = ['h1' => 'text-heading', 'h2' => 'text-title', 'h3' => 'text-section font-semibold'];

    $hasTabs = isset($tabs) && trim((string) $tabs) !== '';

    if ($stickyOffset !== null && ! preg_match('/^-?\d+(\.\d+)?(rem|px|em)$|^0$/', (string) $stickyOffset)) {
        throw new \InvalidArgumentException("ds::page-header `stickyOffset` takes a length such as 3.5rem or 56px, not \"{$stickyOffset}\".");
    }
    if ($sticky && $stickyOffset !== null) {
        $attributes = $attributes->merge(['style' => "--ds-sticky-offset: {$stickyOffset}"]);
    }

    $root = implode(' ', array_filter([
        '@container/header flex flex-col gap-4',
        // Opaque only when it sticks, on the app's own ground, so the page
        // does not show through it as it scrolls under.
        $sticky ? 'sticky top-(--ds-sticky-offset,0px) z-20 bg-surface-sunken py-4' : null,
        $bordered && ! $hasTabs ? 'border-b border-divider pb-4' : null,
    ]));

    // Escaped here: an attribute bag built in PHP prints values as they are.
    $bag = fn (array $action) => new \Illuminate\View\ComponentAttributeBag(array_map(
        fn ($value) => is_string($value) ? e($value) : $value,
        $action['attributes'] ?? [],
    ));
    $secondary = array_values(array_filter((array) $secondary, fn ($a) => is_array($a) && filled($a['label'] ?? null)));
@endphp

<div {{ $attributes->class($root) }} data-ds-page-header>
    @isset($breadcrumb)
        <div>{{ $breadcrumb }}</div>
    @endisset

    @if ($backHref)
        <a href="{{ $backHref }}" class="inline-flex w-fit items-center gap-1.5 rounded-chip text-meta font-medium text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
            <x-ds::icon name="arrow-left" size="4" />
            {{ $backLabel }}
        </a>
    @endif

    {{-- Side by side when the header is wide, the actions under the title
         when it is narrow: a container query, so a header in a split pane
         or beside a sidebar reads its own width, not the window's. --}}
    <div class="flex flex-col gap-4 @2xl/header:flex-row @2xl/header:items-start @2xl/header:justify-between">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <{{ $level }} @class([
                    $sizes[$level],
                    'min-w-0 text-fg',
                    'truncate' => $truncate,
                    'text-pretty' => ! $truncate,
                ]) @if ($truncate) title="{{ $title }}" @endif>{{ $title }}</{{ $level }}>
                @isset($meta)
                    <div class="flex flex-wrap items-center gap-2">{{ $meta }}</div>
                @endisset
            </div>
            @if (isset($description) && trim((string) $description) !== '')
                <div class="mt-1 max-w-prose text-body text-fg-muted">{{ $description }}</div>
            @endif
        </div>

        @if (count($secondary) || isset($actions))
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if (count($secondary))
                    <div @class(['flex flex-wrap items-center gap-2', '[@media(scripting:enabled)]:@max-xl/header:hidden' => $collapseActions])>
                        @foreach ($secondary as $action)
                            <x-ds::button variant="secondary" :href="$action['href'] ?? null" :icon="$action['icon'] ?? null" :tone="$action['tone'] ?? 'neutral'" :attributes="$bag($action)">{{ $action['label'] }}</x-ds::button>
                        @endforeach
                    </div>
                    @if ($collapseActions)
                        <x-ds::dropdown class="@xl/header:hidden [@media(scripting:none)]:hidden" placement="bottom-end">
                            <x-slot:trigger>
                                <x-ds::button variant="secondary" icon="ellipsis-horizontal" :iconOnly="true" :aria-label="$moreLabel" />
                            </x-slot:trigger>
                            @foreach ($secondary as $action)
                                <x-ds::dropdown-item :href="$action['href'] ?? null" :icon="$action['icon'] ?? null" :tone="$action['tone'] ?? 'neutral'" :attributes="$bag($action)">{{ $action['label'] }}</x-ds::dropdown-item>
                            @endforeach
                        </x-ds::dropdown>
                    @endif
                @endif
                {{ $actions ?? '' }}
            </div>
        @endif
    </div>

    @if ($hasTabs)
        <div>{{ $tabs }}</div>
    @endif
</div>
