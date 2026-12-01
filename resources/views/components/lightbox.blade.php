@props([
    /**
     * Which openers it shows: every element on the page marked
     * x-ds-lightbox with this name, in document order. ds::photo-grid's
     * `lightbox` renders one for its own tiles.
     */
    'name' => 'lightbox',
    /** The dialog's name for each photo; ":n" and ":total" are filled in, then ": alt". */
    'label' => __('ds::script.lightbox.label'),
    /** A strip of thumbnails under the photo, one press to any of them. */
    'thumbnails' => false,
    /** A link to the full image, opened in a new tab. */
    'original' => false,
    /** With `original`: the link downloads the file instead (same-origin images only). */
    'download' => false,
    /** A swipe down closes it, as well as Escape and the close button. */
    'dismissible' => true,
])

@php
    $layer = \Shipbytes\BladeUi\Support\Modal::recipe();

    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsLightbox', [
        'label' => (string) $label,
        'dismissible' => (bool) $dismissible,
    ]);

    // The modal's own layer: the trap, Escape, focus in and back out, the
    // scroll lock and the stack (partials/modal.php). Focus goes to the
    // panel, so the arrow keys work at once.
    $focus = $layer['caught']($layer['focus']('dsOpen', '[data-ds-lightbox-panel]'));
    $fade = new \Illuminate\View\ComponentAttributeBag($layer['backdropTransition']);

    $control = 'grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-fg motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-fg/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring disabled:cursor-default disabled:opacity-30 disabled:hover:bg-transparent';
    $side = 'absolute top-1/2 z-10 -translate-y-1/2 bg-fg/10 max-sm:hidden';
@endphp

<div x-data="{{ $state }}" data-ds-lightbox="{{ $name }}" {{ $attributes }}>
    {{-- `dark` on the layer: a photo is seen best on near-black whatever the
         page's theme, and the tokens then give its controls, text and ring
         their dark values with nothing written twice. The panel is its own
         ground, opaque, so it reads the same over a light page and a dark one. --}}
    <div
        x-show="dsOpen"
        x-cloak
        x-effect="{{ $focus }}"
        @keydown.escape.window="{{ $layer['caught']($layer['escape']('dsOpen')) }}"
        data-ds-lightbox-layer
        class="dark fixed inset-0 z-50"
    >
        <div
            x-show="dsOpen"
            {{ $fade }}
            @keydown.tab.prevent="{{ $layer['trap'] }}"
            data-ds-lightbox-panel
            data-ds-state="loading"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            aria-label="{{ str_replace([':n', ':total'], ['1', '1'], $label) }}"
            class="relative flex size-full flex-col bg-surface-sunken text-fg outline-hidden {{ $layer['covered'] }}"
        >
            <div class="flex shrink-0 items-center gap-1 p-2">
                {{-- The dialog's name says the position; this is for the eye. --}}
                <p class="min-w-0 flex-1 px-2 text-body tabular-nums text-fg-muted" aria-hidden="true" data-ds-lightbox-counter></p>
                <button type="button" class="{{ $control }} aria-pressed:bg-fg/15" aria-label="{{ __('ds::script.lightbox.zoom') }}" aria-pressed="false" data-ds-lightbox-zoom>
                    <x-ds::icon name="magnifying-glass-plus" size="5" />
                </button>
                @if ($original)
                    <a href="#" target="_blank" rel="noopener" @if ($download) download @endif class="{{ $control }}" aria-label="{{ $download ? __('ds::script.lightbox.download') : __('ds::script.lightbox.original') }}" data-ds-lightbox-original>
                        <x-ds::icon :name="$download ? 'arrow-down-tray' : 'arrow-top-right-on-square'" size="5" />
                    </a>
                @endif
                <button type="button" class="{{ $control }}" aria-label="{{ __('ds::script.lightbox.close') }}" @click="dsOpen = false" data-ds-lightbox-close>
                    <x-ds::icon name="x-mark" size="6" />
                </button>
            </div>

            {{-- touch-none: every gesture on the stage is the viewer's, so the
                 page never pans or zooms under a swipe or a pinch. --}}
            <div class="relative min-h-0 flex-1 touch-none overflow-hidden select-none" data-ds-lightbox-stage>
                {{-- The thumbnail, drawn large and blurred while the photo
                     loads. It fills the stage, so a press beside the photo
                     lands on it and closes. --}}
                <img alt="" aria-hidden="true" draggable="false" class="absolute inset-0 size-full object-contain opacity-0 blur-xl in-data-[ds-state=loading]:opacity-60" data-ds-lightbox-placeholder />
                <img alt="" draggable="false" class="absolute inset-0 m-auto max-h-full max-w-full cursor-zoom-in origin-center motion-safe:transition-[transform,translate,opacity] motion-safe:duration-dialog-enter motion-safe:ease-enter in-data-ds-zoomed:cursor-grab in-data-ds-still:transition-none in-data-[ds-state=error]:invisible in-data-[ds-state=loading]:invisible" data-ds-lightbox-image />

                <div class="pointer-events-none absolute inset-0 hidden place-items-center in-data-[ds-state=loading]:grid">
                    <x-ds::loader size="lg" label="Loading photo" />
                </div>
                <div class="absolute inset-0 hidden flex-col items-center justify-center gap-3 px-6 text-center in-data-[ds-state=error]:flex" data-ds-lightbox-error>
                    <x-ds::icon name="exclamation-triangle" size="6" class="text-fg-muted" />
                    <p class="text-body text-fg">{{ __('ds::script.lightbox.failed') }}</p>
                    <x-ds::button variant="secondary" size="sm" data-ds-lightbox-retry>{{ __('ds::script.lightbox.retry') }}</x-ds::button>
                </div>

                {{-- On a phone the swipe is the way between photos, and the
                     arrows would cover the edges of a portrait photo. --}}
                <button type="button" class="{{ $control }} {{ $side }} start-3" aria-label="{{ __('ds::script.lightbox.previous') }}" data-ds-lightbox-prev>
                    <x-ds::icon name="chevron-left" size="6" class="rtl:-scale-x-100" />
                </button>
                <button type="button" class="{{ $control }} {{ $side }} end-3" aria-label="{{ __('ds::script.lightbox.next') }}" data-ds-lightbox-next>
                    <x-ds::icon name="chevron-right" size="6" class="rtl:-scale-x-100" />
                </button>
            </div>

            <p class="mx-auto max-w-prose shrink-0 px-4 pt-3 text-center text-body text-fg" hidden data-ds-lightbox-caption></p>

            @if ($thumbnails)
                <div role="toolbar" aria-label="{{ __('ds::script.lightbox.strip') }}" class="flex shrink-0 justify-center gap-1.5 overflow-x-auto p-3" hidden data-ds-lightbox-strip></div>
                <template data-ds-lightbox-thumb>
                    <button type="button" tabindex="-1" class="size-12 shrink-0 cursor-pointer overflow-hidden rounded-control opacity-60 motion-safe:transition-opacity motion-safe:duration-popover-enter motion-safe:ease-enter hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring aria-[current=true]:opacity-100 aria-[current=true]:ring-2 aria-[current=true]:ring-fg">
                        <img alt="" class="size-full object-cover" />
                    </button>
                </template>
            @endif
            <div class="h-3 shrink-0" aria-hidden="true"></div>

            <p role="status" class="sr-only" data-ds-lightbox-status></p>
        </div>
    </div>
</div>
