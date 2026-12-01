@props([
    /** The provider the key is for: "OpenAI". Words the label is made from. */
    'provider' => null,
    /** The field's label. `:provider` is filled in. */
    'label' => ':provider API key',
    /** The field name the new key posts under. */
    'name' => 'api_key',
    /**
     * The saved key as the HOST masks it, "sk-…a1b2". Given, the field shows
     * it with Replace and Remove instead of an empty input. Never the key.
     */
    'hint' => null,
    /** unset | set | valid | invalid | checking: what the host knows of the key. */
    'status' => null,
    /** Words for the status, in place of the default ones: "Rejected: the key has been revoked". */
    'message' => null,
    /** Guidance under the field: where to find a key. */
    'help' => null,
    /** A validation message. Marks the field invalid and opens it for replacing. */
    'error' => null,
    /** What keys look like at the start, "sk-": a hint under the field and in its placeholder, never a check. */
    'prefix' => null,
    /** The provider's logo, an image URL. The `logo` slot takes markup instead. */
    'logo' => null,
    /** A Test button: posts `intent=test` (and dispatches `test` first, which a host may cancel). The `test` slot replaces it. */
    'test' => false,
    /** The name the Test, Remove and Save buttons post their intent under: `intent[openai]` where several share a form. */
    'intent' => 'intent',
    /** A URL: the field is drawn inside its own form posting there, with a Save button. */
    'action' => null,
    'disabled' => false,
    'testLabel' => 'Test',
    'replaceLabel' => 'Replace key',
    'removeLabel' => 'Remove',
    'removeQuestion' => 'Remove this key?',
    'saveLabel' => 'Save',
    'revealLabel' => 'Show key',
    /** The prefix hint; `:prefix` is filled in. */
    'prefixText' => 'Keys start with :prefix',
])

@php
    /*
     * The component never holds a key. It is given the host's masked hint,
     * never renders a value into the field, and so cannot leak one into the
     * page, a Livewire snapshot or a cache. A `value` is refused outright:
     * passing one is the bug.
     */
    if ($attributes->has('value')) {
        throw new \InvalidArgumentException('ds::api-key-field never renders a key: pass the masked `hint` ("sk-…a1b2") for a saved one, and no `value`.');
    }

    $provider = filled($provider) ? trim((string) $provider) : null;
    $label = trim(str_replace(':provider', (string) $provider, (string) $label)) ?: 'API key';
    $status = in_array($status, ['unset', 'set', 'valid', 'invalid', 'checking'], true) ? $status : ($hint ? 'set' : 'unset');
    $hint = filled($hint) ? trim((string) $hint) : null;
    $prefix = filled($prefix) ? (string) $prefix : null;
    $logo = \Shipbytes\BladeUi\Support\Url::picture($logo);

    $id = $attributes->get('id') ?? 'ds-key-'.substr(md5($name.$provider.$label), 0, 8);

    /*
     * The status in words, and its mark: the agent components' marks, so a
     * check that is under way, a key that works and one that was rejected
     * are drawn as running, done and failed are everywhere else.
     */
    $words = match ($status) {
        'checking' => 'Checking the key…',
        'valid' => 'The key works',
        'invalid' => 'The key was rejected',
        'set' => 'Saved',
        default => null,
    };
    $said = filled($message) ? (string) $message : $words;
    $mark = ['checking' => 'running', 'valid' => 'done', 'invalid' => 'failed'][$status] ?? null;

    $form = filled($action);
    $token = $form ? rescue(fn () => csrf_token(), null, false) : null;
    $replacing = $hint === null || filled($error);

    $describedBy = implode(' ', array_filter([
        "{$id}-status",
        $error ? "{$id}-error" : null,
        $help || $prefix ? "{$id}-help" : null,
    ]));

    /*
     * Everything the host wrote on the tag but `class`, `id` and its
     * listeners reaches the input
     * (its wire:model, its own data attributes). What stops a browser or a
     * password manager offering to save or fill it is set here, and the
     * managers' own opt-out attributes are written as a courtesy: they are
     * not a contract any of them keeps.
     */
    // Listeners go on the root, where `test` and the field's own events
    // bubble to; everything else is the input's.
    $isListener = fn ($v, $key) => str_starts_with($key, 'x-on:') || str_starts_with($key, '@');
    $listeners = $attributes->filter($isListener);
    $control = $attributes->except(['class', 'id'])->filter(fn ($v, $key) => ! $isListener($v, $key))->merge([
        'name' => $name,
        'autocomplete' => 'off',
        'spellcheck' => 'false',
        'autocapitalize' => 'off',
        'autocorrect' => 'off',
        'data-1p-ignore' => true,
        'data-lpignore' => 'true',
        'data-bwignore' => true,
        'data-form-type' => 'other',
        'placeholder' => $prefix ? $prefix.'…' : null,
        'aria-describedby' => $describedBy,
        'aria-invalid' => $error || $status === 'invalid' ? 'true' : null,
    ])->filter(fn ($v) => $v !== null);

    $field = \Shipbytes\BladeUi\Support\Field::recipe();
    $summary = 'inline-flex cursor-pointer list-none items-center gap-1 rounded-chip py-0.5 text-meta font-medium text-accent hover:text-accent-hover hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';

    // Test dispatches `test` first; a host that cancels it (a Livewire
    // `x-on:test.prevent`) checks the key itself, and nothing posts.
    $testSlot = isset($test) && $test instanceof \Illuminate\View\ComponentSlot;
    $testing = new \Illuminate\View\ComponentAttributeBag([
        'x-on:click' => "\$el.dispatchEvent(new CustomEvent('test', { bubbles: true, cancelable: true })) || \$event.preventDefault()",
    ]);

    // The mark carries the green; success-coloured words at meta size fall
    // short of 4.5:1 on a light surface.
    $tones = [
        'set' => 'text-fg-muted',
        'checking' => 'text-fg-muted',
        'valid' => 'text-fg-body',
        'invalid' => 'text-danger',
        'unset' => 'text-fg-muted',
    ];
@endphp

<{{ $form ? 'form' : 'div' }}
    x-data
    data-ds-api-key-field="{{ $status }}"
    @if ($form) method="post" action="{{ $action }}" @endif
    {{ $listeners }}
    {{ $attributes->only('class')->merge(['class' => 'flex min-w-0 flex-col gap-1.5']) }}
>
    @if ($token)<input type="hidden" name="_token" value="{{ $token }}" autocomplete="off" />@endif

    <div class="flex min-w-0 items-center gap-2">
        @isset($logo)
            <span aria-hidden="true" class="flex size-5 shrink-0 items-center justify-center">{{ $logo }}</span>
        @elseif ($logo)
            <img src="{{ $logo }}" alt="" width="20" height="20" loading="lazy" class="size-5 shrink-0 rounded-[4px]" />
        @endif
        <label for="{{ $id }}" class="{{ $field['label'] }} min-w-0 truncate">{{ $label }}</label>
    </div>

    @if ($hint !== null)
        {{--
            The default button, first in the form: Enter in the replacement
            field clicks the form's first submit button, which would
            otherwise be Remove's (measured in Chromium: Enter removed the
            key). Hidden, it still is the default, and it saves.
        --}}
        <button type="submit" name="{{ $intent }}" value="save" hidden tabindex="-1" data-ds-api-key-default></button>
        {{-- The saved key, as the host masked it. --}}
        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-2 rounded-control border border-border bg-surface-subtle py-1.5 ps-3 pe-1.5">
            <span class="flex min-w-0 flex-1 items-center gap-2">
                <x-ds::icon name="key" size="4" class="shrink-0 text-fg-muted" />
                <span class="sr-only">Saved key: </span><code class="truncate font-mono text-body text-fg">{{ $hint }}</code>
            </span>
            <span class="flex shrink-0 items-center gap-1.5">
                @if ($testSlot)
                    {{ $test }}
                @elseif ($test)
                    <x-ds::button type="submit" variant="ghost" size="sm" :name="$intent" value="test" :disabled="$disabled" :attributes="$testing">{{ $testLabel }}</x-ds::button>
                @endif
                <x-ds::confirm-button :label="$removeLabel" :question="$removeQuestion" variant="ghost" size="sm" :name="$intent" value="remove" />
            </span>
        </div>
    @endif

    @if ($hint !== null)
        {{-- Replacing is a native disclosure: open with no script. --}}
        <details class="group/replace min-w-0" @if ($replacing) open @endif>
            <summary class="{{ $summary }}">
                {{ $replaceLabel }}
                <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/replace:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
            </summary>
            <div class="mt-1.5">@include('ds::partials.api-key-input')</div>
        </details>
    @else
        @include('ds::partials.api-key-input')
    @endif

    {{-- Polite: a check the host finishes is read out once. Always in the
         page, so the region exists before its words change. --}}
    <p id="{{ $id }}-status" role="status" class="flex items-center gap-1.5 text-meta {{ $tones[$status] }} empty:sr-only">@if ($said !== null)@if ($mark)@include('ds::partials.agent-mark', ['status' => $mark, 'size' => 'sm'])@elseif ($status === 'set')<x-ds::icon name="lock-closed" size="4" />@endif<span>{{ $said }}</span>@endif</p>

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-start gap-1.5 text-meta text-danger">
            <x-ds::icon name="exclamation-circle" size="3.5" class="mt-0.5" />
            <span>{{ $error }}</span>
        </p>
    @endif
    @if ($help || $prefix)
        <p id="{{ $id }}-help" class="text-meta text-fg-muted">{{ $help }}@if ($help && $prefix) @endif{{ $prefix ? str_replace(':prefix', $prefix, (string) $prefixText).'.' : '' }}</p>
    @endif
</{{ $form ? 'form' : 'div' }}>
