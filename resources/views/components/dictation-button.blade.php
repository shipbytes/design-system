@props([
    /** The id of the input or textarea it types into. Left out, it only dispatches `result`. */
    'for' => null,
    /** A BCP 47 language, "en-GB". Defaults to the page's lang. */
    'lang' => null,
    /** Keep listening through pauses until pressed again, instead of stopping after one phrase. */
    'continuous' => false,
    /** Show the words in the status line as they are heard, before they are final. */
    'interim' => false,
    /** Stop after this many milliseconds with nothing heard; 0 to leave it to the browser. */
    'timeout' => 8000,
    /** The button's name at rest, and while listening. */
    'label' => 'Dictate',
    'stopLabel' => 'Stop dictation',
    /** sm | md */
    'size' => 'md',
    /** ghost | secondary */
    'variant' => 'ghost',
])

@php
    $size = $size === 'sm' ? 'sm' : 'md';
    $variant = $variant === 'secondary' ? 'secondary' : 'ghost';

    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsDictation', array_filter([
        'for' => $for,
        'lang' => $lang,
        'continuous' => (bool) $continuous,
        'interim' => (bool) $interim,
        'timeout' => is_numeric($timeout) ? max(0, (int) $timeout) : 8000,
        'words' => [
            'start' => (string) $label,
            'stop' => (string) $stopLabel,
            'listening' => 'Listening…',
            'errors' => [
                'not-allowed' => 'Microphone permission was denied.',
                'service-not-allowed' => 'Dictation is not allowed here.',
                'no-speech' => 'No speech was heard.',
                'audio-capture' => 'No microphone was found.',
                'network' => 'Dictation needs a network connection.',
                'language-not-supported' => 'Dictation does not support this language.',
                'other' => 'Dictation stopped.',
            ],
        ],
    ], fn ($v) => $v !== null));

    $button = implode(' ', [
        'relative grid shrink-0 cursor-pointer place-items-center rounded-full',
        'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring',
        'aria-pressed:text-danger',
        $size === 'sm' ? 'size-8' : 'size-11 sm:size-9',
        $variant === 'secondary'
            ? 'border border-border bg-surface text-fg shadow-raised hover:bg-surface-subtle'
            : 'text-fg-muted hover:bg-fg/5 hover:text-fg',
    ]);
@endphp

{{-- Hidden until the script has found speech recognition in this browser:
     where there is none, no button at all rather than one that does nothing. --}}
<span
    hidden
    x-data="{{ $state }}"
    data-ds-dictation
    {{ $attributes->merge(['class' => 'group/dictate inline-flex items-center gap-2']) }}
>
    <button type="button" class="{{ $button }}" aria-pressed="false" aria-label="{{ $label }}" data-ds-dictation-button>
        {{-- While listening, a ring that pulses outward; with reduced motion
             it stays, still, so the state is still there to see. --}}
        <span class="pointer-events-none absolute inset-0 hidden rounded-full ring-2 ring-danger group-data-[ds-state=listening]/dictate:block motion-safe:animate-ping" aria-hidden="true"></span>
        <x-ds::icon name="microphone" :size="$size === 'sm' ? 4 : 5" />
    </button>
    <span role="status" class="min-w-0 text-meta text-fg-muted empty:sr-only group-data-[ds-state=error]/dictate:text-danger" data-ds-dictation-status></span>
</span>
