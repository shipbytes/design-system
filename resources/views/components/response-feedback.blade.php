@props([
    /** The reader's saved rating, from the server: up | down | null. */
    'value' => null,
    /** A URL: the component is a real form posting there. Left out, it dispatches `feedback` for the host to save (needs the script). */
    'action' => null,
    /** The field the rating posts under: up, down, or empty for cleared. */
    'name' => 'feedback',
    /** Reasons offered after a thumbs down, as chips: a list of words, or [value => words]. Post as `reason[]`. */
    'reasons' => [],
    /** A comment box after a thumbs down, posting as `comment`. */
    'comment' => true,
    /** The feedback was received: the thanks shows, and the follow-up does not. */
    'submitted' => false,
    /** The id (or a CSS selector) of the answer's text: adds a copy button. */
    'copy' => null,
    /** sm | md, for every button. */
    'size' => 'sm',
    /** ghost (no tray) | muted | floating, as ds::toolbar. */
    'variant' => 'ghost',
    /**
     * Shown only while the pointer is over, or focus is in, the nearest
     * ancestor marked `group/message` (or the toolbar itself). Always shown on
     * a touch screen, and once anything is pressed.
     */
    'showOnHover' => false,
    /** The toolbar's name. */
    'label' => 'Response actions',
    'upLabel' => 'Good response',
    'downLabel' => 'Bad response',
    'copyLabel' => 'Copy',
    'moreLabel' => 'Tell us more',
    'reasonsLabel' => 'What went wrong?',
    'commentLabel' => 'Anything else? (optional)',
    'sendLabel' => 'Send',
    'thanks' => 'Thanks for the feedback',
])

@php
    $value = in_array($value, ['up', 'down'], true) ? $value : '';
    $size = $size === 'md' ? 'md' : 'sm';
    $variant = in_array($variant, ['ghost', 'muted', 'floating'], true) ? $variant : 'ghost';
    $submitted = (bool) $submitted;

    $choices = [];
    foreach (is_iterable($reasons) ? $reasons : [] as $key => $words) {
        $words = trim((string) $words);
        if ($words !== '') {
            $choices[] = ['value' => is_string($key) ? $key : $words, 'label' => $words];
        }
    }
    $followUp = $choices !== [] || $comment;
    $asking = $followUp && $value === 'down' && ! $submitted;
    $thanked = $value !== '' && ! $asking;

    $form = filled($action);
    // A session is what a token is kept in; a host without one gets none.
    $token = $form ? rescue(fn () => csrf_token(), null, false) : null;
    $id = $attributes->get('id') ?? 'ds-fb-'.substr(md5($name.$action.$copy.$label), 0, 8);

    // Literal, for the scanner. Pressed, open or thanked, it stays.
    $reveal = $showOnHover
        ? 'opacity-0 motion-safe:transition-opacity motion-safe:duration-popover-enter motion-safe:ease-enter hover:opacity-100 focus-within:opacity-100 group-hover/message:opacity-100 group-focus-within/message:opacity-100 pointer-coarse:opacity-100 has-aria-pressed:opacity-100 has-open:opacity-100'
        : '';

    $root = $attributes->merge(array_filter([
        'id' => $id,
        'method' => $form ? 'post' : null,
        'action' => $form ? $action : null,
        'data-ds-feedback' => $value === '' ? 'none' : $value,
        'class' => trim("flex min-w-0 flex-col items-start gap-2 {$reveal}"),
    ], fn ($v) => $v !== null));

    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsFeedback');

    $choice = fn (string $which) => [
        'type' => 'submit',
        'name' => $name,
        // The pressed one posts nothing, so pressing it again clears.
        'value' => $value === $which ? '' : $which,
        'data-ds-feedback-choice' => $which,
    ];
@endphp

<{{ $form ? 'form' : 'div' }} x-data="{{ $state }}" {{ $root }}>
    @if ($token)<input type="hidden" name="_token" value="{{ $token }}" autocomplete="off" />@endif

    <x-ds::toolbar :label="$label" :variant="$variant" :size="$size">
        <x-ds::toolbar-button :label="$upLabel" icon="hand-thumb-up" :iconOnly="true" :tooltip="true" :pressed="$value === 'up'" :attributes="new \Illuminate\View\ComponentAttributeBag($choice('up'))" />
        <x-ds::toolbar-button :label="$downLabel" icon="hand-thumb-down" :iconOnly="true" :tooltip="true" :pressed="$value === 'down'" :attributes="new \Illuminate\View\ComponentAttributeBag($choice('down'))" />
        @if (filled($copy))
            <x-ds::copy-button :target="$copy" :label="$copyLabel" :iconOnly="true" variant="ghost" :size="$size" data-ds-toolbar-item data-ds-glide-item />
        @endif
        {{ $slot }}
    </x-ds::toolbar>

    @if ($followUp)
        {{--
            The follow-up is in the page, under the buttons, not floating: its
            reasons and comment post with the rating in the one form, and a
            panel floating over a scrolling transcript would be cut off.
            Opened by the server under a saved thumbs down, by the script on
            the press.
        --}}
        <details data-ds-feedback-more class="group/more w-full max-w-md" @if ($asking) open @else hidden @endif>
            <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-chip py-0.5 text-meta font-medium text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                {{ $moreLabel }}
                <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/more:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
            </summary>
            <div class="mt-2 flex flex-col gap-3 rounded-panel border border-border bg-surface p-3">
                @if ($choices !== [])
                    <x-ds::chip-group :label="$reasonsLabel" name="reason" :multiple="true" size="sm">
                        @foreach ($choices as $reason)
                            <x-ds::chip :value="$reason['value']">{{ $reason['label'] }}</x-ds::chip>
                        @endforeach
                    </x-ds::chip-group>
                @endif
                @if ($comment)
                    <x-ds::input as="textarea" :rows="2" name="comment" :label="$commentLabel" :id="$id.'-comment'" />
                @endif
                <div>
                    <x-ds::button type="submit" size="sm" :name="$name" value="down" data-ds-feedback-send>{{ $sendLabel }}</x-ds::button>
                </div>
            </div>
        </details>
    @endif

    {{-- Outside the buttons, polite: written once the choice is final. --}}
    <p role="status" data-ds-feedback-thanks="{{ $thanks }}" class="text-meta text-fg-muted empty:sr-only">@if ($thanked){{ $thanks }}@endif</p>
</{{ $form ? 'form' : 'div' }}>
