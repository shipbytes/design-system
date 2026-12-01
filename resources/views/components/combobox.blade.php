@props([
    /** Submitted field name. With `multiple`, `[]` is appended for you. */
    'name',
    /** value => label. Filtered in the browser, so this is the whole list. */
    'options' => [],
    /** Selected value, or an array of them when `multiple`. */
    'value' => null,
    'label' => null,
    /** Shown in the field before anything is typed or chosen. */
    'placeholder' => __('ds::forms.combobox.placeholder'),
    /** Pick several. Chosen values render as removable chips in the field. */
    'multiple' => false,
    'help' => null,
    'error' => null,
    'disabled' => false,
    /** Shown when the filter matches nothing. */
    'emptyText' => __('ds::forms.no_matches'),
])

@php
    // Stable under wire:model, random otherwise: see Support\ControlId.
    $id = \Shipbytes\BladeUi\Support\ControlId::for($attributes, $label, $name);
    $describedBy = $error ? "{$id}-error" : ($help ? "{$id}-help" : null);

    $options = collect($options)
        ->map(fn ($optionLabel, $optionValue) => [
            'value' => (string) $optionValue,
            'label' => (string) $optionLabel,
        ])
        ->values()
        ->all();

    $selected = $multiple
        ? array_values(array_map('strval', (array) ($value ?? [])))
        : ($value === null ? [] : [(string) $value]);

    /*
     * A combobox is a SELECT WITH A TEXT FILTER, and `multiple` is a mode of it
     * rather than a second component. The keyboard handling, the popover, the
     * option list and the aria wiring are identical; chips in the field and
     * aria-multiselectable are the whole difference. Two components would mean
     * two copies of the arrow-key logic, which is exactly the pair that drifts.
     */
    /*
     * wire:model and x-model go on the root beside x-modelable, tied to
     * `dsValue`, which follows `selected` both ways: a value, or with
     * `multiple` a list. Only when bound, so an unbound combobox's scope is
     * as it was.
     */
    $isModel = fn ($v, $key) => str_starts_with($key, 'wire:model') || str_starts_with($key, 'x-model');
    $model = $attributes->filter($isModel);
    $bound = $model->isNotEmpty();

    $state = json_encode(array_merge([
        'open' => false,
        'query' => '',
        'selected' => $selected,
        'multiple' => (bool) $multiple,
        'options' => $options,
    ], $bound ? ['dsValue' => $multiple ? $selected : ($selected[0] ?? null)] : []));

    // dsValue to selected, and back; each side only when it differs, so the
    // two watchers do not chase each other. The host's value wins at start.
    $sync = <<<'JS'
        const list = (v) => v === null || v === undefined || v === '' ? [] : (Array.isArray(v) ? v.map(String) : [String(v)]);
        const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
        const fromHost = () => { const n = list(dsValue); if (! same(n, selected)) selected = multiple ? n : n.slice(0, 1) };
        $watch('dsValue', fromHost);
        $watch('selected', (v) => { const n = multiple ? [...v] : (v[0] ?? null); if (! same(n, dsValue)) dsValue = n });
        $nextTick(fromHost);
        JS;

    $nativeOptions = collect($options);

    $field = implode(' ', [
        'flex w-full flex-wrap items-center gap-1.5 rounded-control border bg-surface',
        'px-[calc(--spacing(2)-1px)] py-[calc(--spacing(1.5)-1px)] shadow-raised motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-focus-ring',
        $error ? 'border-danger' : 'border-border',
        $disabled ? 'cursor-not-allowed bg-surface-subtle' : 'hover:border-fg/20',
    ]);

    // The list, its options and its arrow keys are the listbox recipe, which
    // the time picker draws with too: see resources/views/partials/listbox.php.
    $listbox = \Shipbytes\BladeUi\Support\Listbox::recipe();
    $moveFocus = $listbox['move'];
@endphp

<div
    x-data="{{ $state }}"
    @if ($bound) x-modelable="dsValue" {{ $model }} x-init="{{ $sync }}" @endif
    {{ $attributes->only('class')->merge(['class' => 'relative block w-full']) }}
>
    @if ($label)
        <label id="{{ $id }}-label" for="{{ $id }}" class="mb-1.5 block text-body font-medium text-fg">{{ $label }}</label>
    @endif

    {{-- The value posts through hidden inputs, so this submits in a plain form
         exactly like a native `select`.

         They post only with Alpine: the single case's one static input is
         drawn disabled and enabled by Alpine, and the multiple case's are
         x-for's. Without Alpine the native select below posts instead, the
         reader's own choice (until 30B a page without Alpine posted the
         initial value, whatever the reader did). --}}
    @if ($multiple)
        <template x-for="picked in selected" :key="picked">
            <input type="hidden" name="{{ $name }}[]" :value="picked" />
        </template>
    @else
        <input
            type="hidden"
            name="{{ $name }}"
            value="{{ $selected[0] ?? '' }}"
            :value="selected[0] ?? ''"
            disabled
            x-bind:disabled="false"
        />
    @endif

    {{-- Without Alpine, the field: a native select of the same options,
         posting the same name, so what the reader chooses is what posts.
         Alpine disables and hides it (a disabled field posts nothing), and
         shows the filter field below, which is drawn hidden. --}}
    <select
        name="{{ $multiple ? $name.'[]' : $name }}"
        @if ($multiple) multiple size="{{ min(6, max(2, count($options))) }}" @endif
        @if ($label) aria-labelledby="{{ $id }}-label" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @disabled($disabled)
        x-bind:disabled="true"
        x-bind:hidden="true"
        data-ds-combobox-native
        class="block w-full rounded-control border bg-surface px-[calc(--spacing(3)-1px)] py-[calc(--spacing(2)-1px)] text-body text-fg shadow-raised focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring {{ $error ? 'border-danger' : 'border-border' }}"
    >
        @unless ($multiple)
            <option value="">{{ $placeholder }}</option>
        @endunless
        @foreach ($nativeOptions as $option)
            <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $selected, true))>{{ $option['label'] }}</option>
        @endforeach
    </select>

    {{-- Clicking anywhere in the field focuses the text input. A combobox whose
         chips take the click and leave the caret elsewhere feels broken. --}}
    <div class="{{ $field }}" hidden x-bind:hidden="false" @unless ($disabled) @click="open = true; $refs.search.focus()" @endunless>
        @if ($multiple)
            {{-- Chips live INSIDE the field rather than under it: a list of
                 choices that sits below the control reads as results, and people
                 try to click them to select rather than to remove. --}}
            <template x-for="picked in selected" :key="picked">
                <span class="inline-flex max-w-full items-center gap-1 rounded-chip bg-neutral-tint py-0.5 pr-1 pl-2 text-meta font-medium text-on-neutral-tint">
                    <span class="truncate" x-text="options.find((o) => o.value === picked)?.label ?? picked"></span>
                    <button
                        type="button"
                        class="shrink-0 rounded-chip p-0.5 opacity-60 motion-safe:transition-opacity motion-safe:duration-popover-enter motion-safe:ease-enter hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus-ring"
                        :aria-label="'Remove ' + (options.find((o) => o.value === picked)?.label ?? picked)"
                        @click.stop="selected = selected.filter((v) => v !== picked)"
                    >
                        <x-ds::icon name="x-mark" variant="micro" size="3" />
                    </button>
                </span>
            </template>
        @endif

        <input
            type="text"
            id="{{ $id }}"
            x-ref="search"
            x-model="query"
            @focus="open = true"
            @click.stop="open = true"
            @keydown.arrow-down.prevent="open = true; $nextTick(() => $el.closest('[x-data]').querySelector('[role=option]')?.focus())"
            {{-- Stopped only when it closes the list. With the list already
                 closed, Escape belongs to whatever holds the field: a popover
                 or a modal around it would otherwise never hear it. --}}
            @keydown.escape="if (open) { $event.stopPropagation(); open = false }"
            {{-- Backspace on an empty query removes the last chip. Without it the
                 only way to undo a selection is to aim at a 12px ✕. --}}
            @keydown.backspace="if (multiple && query === '' && selected.length) selected = selected.slice(0, -1)"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="open"
            aria-controls="{{ $id }}-listbox"
            @if ($label) aria-labelledby="{{ $id }}-label" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @disabled($disabled)
            :placeholder="selected.length && ! multiple
                ? (options.find((o) => o.value === selected[0])?.label ?? '')
                : @js($placeholder)"
            class="min-w-24 flex-1 border-0 bg-transparent px-1 py-0.5 text-body text-fg outline-hidden placeholder:text-fg-muted disabled:cursor-not-allowed"
        />

        <x-ds::icon
            name="chevron-down"
            variant="mini"
            size="4"
            class="shrink-0 text-fg-muted motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter"
            ::class="open && 'rotate-180'"
        />
    </div>

    {{-- x-ds-anchor is an enhancement, as on ds::select: with the script the
         list flips above the field when there is no room below and escapes a
         clipping ancestor, a scrolling modal body included; without it, the
         absolute classes below place it, as in 1.x. --}}
    <ul
        x-show="open"
        x-cloak
        x-ds-anchor="{ open: open, reference: $el.previousElementSibling, placement: 'bottom-start', offset: 4, width: 'reference' }"
        id="{{ $id }}-listbox"
        @click.outside="open = false; query = ''"
        @keydown.escape.stop="open = false; $refs.search.focus()"
        @keydown.arrow-down.prevent="{{ $moveFocus }}"
        @keydown.arrow-up.prevent="{{ $moveFocus }}"
        @keydown.home.prevent="{{ $moveFocus }}"
        @keydown.end.prevent="{{ $moveFocus }}"
        x-transition:enter="motion-safe:transition motion-safe:duration-popover-enter motion-safe:ease-enter"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        role="listbox"
        :aria-multiselectable="multiple"
        @if ($label) aria-labelledby="{{ $id }}-label" @endif
        class="{{ $listbox['panel'] }}"
    >
        <template
            x-for="option in options.filter((o) => o.label.toLowerCase().includes(query.trim().toLowerCase()))"
            :key="option.value"
        >
            <li
                role="option"
                tabindex="-1"
                :data-value="option.value"
                :aria-selected="selected.includes(option.value)"
                @click="
                    selected = multiple
                        ? (selected.includes(option.value)
                            ? selected.filter((v) => v !== option.value)
                            : [...selected, option.value])
                        : [option.value];
                    query = '';
                    if (! multiple) { open = false; $refs.search.focus() }
                "
                @keydown.enter.prevent="$el.click()"
                @keydown.space.prevent="$el.click()"
                class="{{ $listbox['option'] }}"
            >
                <span class="truncate" x-text="option.label"></span>
                <x-ds::icon
                    name="check"
                    variant="mini"
                    size="4"
                    class="shrink-0 text-accent"
                    x-show="selected.includes(option.value)"
                />
            </li>
        </template>

        {{-- An empty list with no message reads as a broken control. --}}
        <li
            x-show="! options.filter((o) => o.label.toLowerCase().includes(query.trim().toLowerCase())).length"
            class="{{ $listbox['empty'] }}"
        >{{ $emptyText }}</li>
    </ul>

    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 flex items-start gap-1.5 text-meta text-danger">
            <x-ds::icon name="exclamation-circle" size="3.5" class="mt-0.5" />
            <span>{{ $error }}</span>
        </p>
    @elseif ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-meta text-fg-muted">{{ $help }}</p>
    @endif
</div>
