@props([
    /** What the bar says while the form has changes. */
    'message' => __('ds::forms.save-bar.message'),
    'saveLabel' => __('ds::forms.save'),
    'discardLabel' => __('ds::forms.save-bar.discard'),
    /** The id of the form it saves and resets. Left out, the form it sits in. */
    'form' => null,
    /**
     * Null: the script watches the form and compares it with what it held on
     * load. True or false: the host says, and the script does not watch (a
     * Livewire form, whose fields post nothing: see the docs' wire:dirty
     * recipe).
     */
    'dirty' => null,
    /** The Save button shows its spinner and takes no second press. */
    'saving' => false,
    /** Why the last save failed. Keeps the bar up, and is read at once. */
    'error' => null,
    /** bottom | top: the edge of the form's scroll area it sticks to. */
    'position' => 'bottom',
    /** Ask before leaving the page while there are changes. Off by default; browsers write their own words. */
    'guard' => false,
])

@php
    $top = $position === 'top';
    $up = $dirty === true || filled($error);

    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsSaveBar', array_filter([
        'form' => $form,
        'watch' => $dirty === null,
        'guard' => (bool) $guard,
        'pinned' => filled($error),
    ], fn ($v) => $v !== null));

    /*
     * Without the script this is the end of the form: a row of two native
     * buttons. dsSaveBar marks it floating, and only then does it stick to
     * the edge of the scroll area and hide while clean. Sticky rather than
     * fixed: it stays inside the form's column (beside a sidebar, inside a
     * panel), and the room it keeps at the end of the form is what stops it
     * covering the last field.
     *
     * Clean, it is taken out of the flow (absolute) as well as out of sight,
     * so a form with nothing to save keeps no gap at its end, and three
     * forms on a settings page keep three none. Sticky only while dirty,
     * and sticky inside its own form's box, so the bars of several forms
     * never sit on one another: each stays within the form it saves.
     */
    $classes = implode(' ', [
        'z-30 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-panel border border-border bg-surface px-4 py-3 text-body text-fg-body',
        'data-[ds-save-bar=floating]:data-ds-dirty:sticky data-[ds-save-bar=floating]:not-data-ds-dirty:absolute data-[ds-save-bar=floating]:shadow-overlay',
        $top
            ? 'data-[ds-save-bar=floating]:top-[max(--spacing(3),env(safe-area-inset-top))]'
            : 'data-[ds-save-bar=floating]:bottom-[max(--spacing(3),env(safe-area-inset-bottom))]',
        // Clean: out of sight, out of the tab order and the accessibility
        // tree (visibility), sliding off its edge where motion is welcome.
        'data-[ds-save-bar=floating]:not-data-ds-dirty:invisible data-[ds-save-bar=floating]:not-data-ds-dirty:opacity-0',
        $top ? 'data-[ds-save-bar=floating]:not-data-ds-dirty:-translate-y-4' : 'data-[ds-save-bar=floating]:not-data-ds-dirty:translate-y-4',
        'motion-safe:transition-[translate,opacity,visibility] motion-safe:duration-slide-enter motion-safe:ease-enter',
    ]);
@endphp

<div
    role="region"
    aria-label="{{ $message }}"
    x-data="{{ $state }}"
    @if ($up) data-ds-dirty @endif
    {{ $attributes->class($classes) }}
>
    <p class="flex min-w-0 flex-1 items-center gap-2 font-medium text-fg">
        <x-ds::icon :name="$error ? 'exclamation-circle' : 'pencil-square'" size="4" :class="$error ? 'shrink-0 text-danger' : 'shrink-0 text-fg-muted'" />
        <span class="min-w-0">{{ $message }}</span>
    </p>

    @if ($error)
        <p role="alert" class="basis-full text-meta text-danger sm:order-last">{{ $error }}</p>
    @endif

    <div class="ms-auto flex items-center gap-2">
        {{-- The form's own reset and submit, so both work with no script. --}}
        <x-ds::button type="reset" variant="ghost" size="sm" :form="$form" :disabled="$saving">{{ $discardLabel }}</x-ds::button>
        <x-ds::button type="submit" size="sm" :form="$form" :loading="$saving">{{ $saveLabel }}</x-ds::button>
    </div>

    {{-- The message again, written here by the script once per appearance:
         the region itself appearing is silent. --}}
    <span role="status" class="sr-only" data-ds-save-bar-status data-ds-message="{{ $message }}"></span>
</div>
