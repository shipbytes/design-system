@props([
    /** What the boxes are for ("It can", "Notify me about"). Becomes the legend. */
    'label',
    /** Kept as the accessible name, not shown: for a group whose meaning is plain from what is around it. */
    'hideLabel' => false,
    /** Guidance for the group as a whole, under the legend. Replaced by `error`, never stacked with it. */
    'help' => null,
    /** Validation message for the group ("Choose at least one"). Errors belong here, not on one box. */
    'error' => null,
    /**
     * The label of a box above the others that sets them all, and shows
     * checked, unchecked or mixed as they change ("Everything"). Needs the
     * core script; without it the box is not drawn, and each box still posts.
     */
    'all' => null,
])

@php
    // Stable under wire:model, random otherwise: see Support\ControlId.
    $id = \Shipbytes\BladeUi\Support\ControlId::for($attributes, $label);
    $describedBy = \Shipbytes\BladeUi\Support\Field::describedBy($id, $error, $help);
    $field = \Shipbytes\BladeUi\Support\Field::recipe();

    /*
     * The boxes have rendered by the time this runs (a slot renders before its
     * component), so with `all` each one is marked as a box it sets, on the
     * type every ds::checkbox writes. A box from elsewhere, or a disabled one,
     * is left as it is.
     */
    $boxes = (string) $slot;
    if (filled($all)) {
        $boxes = str_replace('type="checkbox"', 'type="checkbox" data-ds-check-item=""', $boxes);
    }
@endphp

{{--
    A fieldset with a legend, as radio-group: the legend is what a screen
    reader says as the group is entered, so the boxes read as answers to one
    question. The group's error is said with it, through aria-describedby.
--}}
<fieldset
    {{ $attributes->merge(['class' => 'min-w-0']) }}
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    @if (filled($all)) x-data x-ds-check-all @endif
>
    <legend class="{{ $hideLabel ? 'sr-only' : $field['label'] }}">{{ $label }}</legend>

    @if (filled($help) && blank($error))
        <p id="{{ $id }}-help" class="mt-0.5 text-meta text-fg-muted">{{ $help }}</p>
    @endif

    <div @class(['flex flex-col gap-3', 'mt-3' => ! $hideLabel || filled($help)])>
        @if (filled($all))
            {{-- Drawn hidden, shown by x-ds-check-all: a box that sets the
                 others does nothing without the script, so it is not there
                 without it. It has no name, so it never posts. --}}
            <div hidden data-ds-check-all-hidden class="border-b border-divider pb-3">
                <x-ds::checkbox :label="$all" data-ds-check-all="" />
            </div>
        @endif
        {{ new \Illuminate\Support\HtmlString($boxes) }}
    </div>

    @if (filled($error))
        <p id="{{ $id }}-error" class="mt-2 {{ str_replace('mt-1.5 ', '', $field['error']) }}">
            <x-ds::icon name="exclamation-circle" size="3.5" class="mt-0.5" />
            <span>{{ $error }}</span>
        </p>
    @endif
</fieldset>
