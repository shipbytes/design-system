@props([
    /** What the toggles set ("Alignment", "Text style"). The group's accessible name. Required. */
    'label',
    /** single | multiple — one of (radio semantics) or any of (independent pressed buttons). */
    'type' => 'single',
    /** Posts the pressed values through hidden inputs; `[]` is added for multiple. Leave it out to post nothing. */
    'name' => null,
    /** sm | md, for every toggle: 32px or 36px. Inside a toolbar, the toolbar's when not set here. */
    'size' => null,
    /** True by default: `label` names the group without being shown. False shows it above, in the field label's style. */
    'hideLabel' => true,
    /** Guidance under the toggles. Replaced by `error`, never stacked with it. */
    'help' => null,
    /** Validation message under the toggles, tied to the group by aria-describedby. */
    'error' => null,
])

@php
    if (! in_array($type, ['single', 'multiple'], true)) {
        throw new \InvalidArgumentException("ds::toggle-group \"{$label}\": `type` is single or multiple, not \"{$type}\".");
    }

    $single = $type === 'single';
    $tray = \Shipbytes\BladeUi\Support\Tray::recipe();
    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsToggleGroup', ['type' => $type]);

    // wire:model and x-model go on the root beside x-modelable, which ties
    // them to dsValue both ways, as on otp-input. The hidden inputs only post.
    $isModel = fn ($value, $key) => str_starts_with($key, 'wire:model') || str_starts_with($key, 'x-model');
    $model = $attributes->filter($isModel);

    /*
     * A shown label or a message needs a box around the group to hold them:
     * the host's class goes on that box then (it is what sits in the page).
     * With neither, the group is the root, as it always was.
     */
    $wrapped = ! $hideLabel || filled($help) || filled($error);
    $baseId = $wrapped ? \Shipbytes\BladeUi\Support\ControlId::for($attributes, $label, $name) : null;
    $describedBy = $wrapped ? \Shipbytes\BladeUi\Support\Field::describedBy($baseId, $error, $help) : null;
    $groupAttributes = $attributes->filter(fn ($value, $key) => ! $isModel($value, $key));
    if ($wrapped) {
        $groupAttributes = $groupAttributes->except(['class', 'id'])->merge(array_filter([
            'id' => $attributes->get('id'),
            'aria-describedby' => $describedBy,
            'aria-invalid' => $single && filled($error) ? 'true' : null,
        ]));
    }
@endphp
@if ($wrapped)
<div {{ $attributes->only('class') }}>
    @unless ($hideLabel)
        <div id="{{ $baseId }}-label" class="mb-1.5 {{ \Shipbytes\BladeUi\Support\Field::recipe()['label'] }}">{{ $label }}</div>
    @endunless
@endif

{{-- Single is a radiogroup of role=radio buttons; multiple, a group of
     aria-pressed buttons. The keyboard is dsToggleGroup's on its own, and the
     toolbar's inside one. The highlight is the toolbar's tray highlight; in a
     toolbar this one stands down and the toolbar's covers these toggles. --}}
<div
    role="{{ $single ? 'radiogroup' : 'group' }}"
    {{ $wrapped && ! $hideLabel ? 'aria-labelledby' : 'aria-label' }}="{{ $wrapped && ! $hideLabel ? $baseId.'-label' : $label }}"
    data-ds-toggle-group
    data-ds-glide
    x-data="{{ $state }}"
    x-modelable="dsValue"
    {{ $model }}
    x-ds-glide.hover
    {{ $groupAttributes->merge(['class' => $tray['group']]) }}
>
    <span data-ds-glide-highlight hidden aria-hidden="true" class="{{ $tray['highlight'] }}"></span>
    {{ $slot }}
</div>
@if ($wrapped)
    @include('ds::partials.field-message', ['id' => $baseId, 'error' => $error, 'help' => $help])
</div>
@endif
