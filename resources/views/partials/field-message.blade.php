{{--
    A field's message: its error, or else its help, never both. The ONE
    pattern ds::input draws and every control that took `error` and `help`
    in batch 30B includes: ids `{id}-error` and `{id}-help`, which
    Support\Field::describedBy() names for the control's aria-describedby,
    and the field recipe's classes. `tight` closes the gap to mt-0.5, for a
    message under a label rather than under a control (the switch).
--}}
@php
    $recipe = \Shipbytes\BladeUi\Support\Field::recipe();
    $gap = ($tight ?? false) ? fn ($c) => str_replace('mt-1.5', 'mt-0.5', $c) : fn ($c) => $c;
@endphp
@if (filled($error ?? null))
<p id="{{ $id }}-error" class="{{ $gap($recipe['error']) }}">
    <x-ds::icon name="exclamation-circle" size="3.5" class="mt-0.5" />
    <span>{{ $error }}</span>
</p>
@elseif (filled($help ?? null))
<p id="{{ $id }}-help" class="{{ $gap($recipe['help']) }}">{{ $help }}</p>
@endif
