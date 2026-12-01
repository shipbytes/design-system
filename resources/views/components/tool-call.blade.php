@props([
    /** The tool's name, as the agent called it: "search_docs". */
    'name',
    /** pending | running | done | failed | cancelled | waiting (waiting: it needs the reader's approval). */
    'status' => 'done',
    /** What the call did, in a few words: "3 results for “refund policy”". */
    'summary' => null,
    /** How long it took, in seconds. */
    'duration' => null,
    /** What it was called with: an array or object (drawn as JSON), a JSON string (decoded), or plain text. */
    'arguments' => null,
    /** What it returned, the same forms. */
    'result' => null,
    /** Why it failed, shown in a danger block. */
    'error' => null,
    /** Open on first paint. A call waiting for approval is always open. */
    'open' => false,
    /** A Heroicon for the tool, beside its name. */
    'icon' => null,
    /** At most this many lines tall, for the arguments and the result; the rest scrolls inside. */
    'maxHeight' => null,
    /** The most JSON nodes drawn, as ds::json-viewer's maxNodes. */
    'maxNodes' => 2000,
    /** The result was cut by the host: true says so, a URL also links to the whole of it. */
    'truncated' => false,
    /** Copy buttons on the arguments and the result. Need Alpine and the package's script. */
    'copy' => true,
    'argumentsLabel' => 'Arguments',
    'resultLabel' => 'Result',
    'errorLabel' => 'Error',
    'approvalText' => 'Waiting for your approval',
    'truncatedText' => 'Result truncated.',
    'fullResultText' => 'See the full result',
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    $state = AgentState::normalise($status);
    $word = AgentState::word($state, is_array($statusText) ? $statusText : null);
    $waiting = $state === 'waiting';
    $id = $attributes->get('id');

    /*
     * Arguments and results arrive as a PHP value or, as most model APIs
     * send them, a JSON string. A string that decodes to an object or array
     * is drawn as JSON; any other string is text, in a code block.
     */
    $view = function ($value) {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            $trimmed = ltrim($value);
            if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                json_decode($value);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return ['json', $value];
                }
            }

            return ['text', $value];
        }

        return ['data', $value];
    };
    $sections = array_filter([
        'arguments' => ($v = $view($arguments)) ? [...$v, $argumentsLabel] : null,
        'result' => ($v = $view($result)) ? [...$v, $resultLabel] : null,
    ]);

    $short = AgentState::duration($duration, true);
    $truncatedHref = is_string($truncated) && $truncated !== '' ? $truncated : null;
    $hasError = $error !== null && trim((string) $error) !== '';
    $hasBody = $sections !== [] || $hasError || $waiting || isset($actions) || $truncated;

    $frame = $waiting
        ? 'border-warning ring-2 ring-warning/25'
        : 'border-border';
@endphp

{{--
    A native disclosure: it opens with no script, and find-in-page opens it.
    x-ds-keep-toggle, an enhancement, keeps the reader's open or closed when
    the host re-renders the run; data-ds-open-required tells it that a call
    waiting for approval must show its buttons, whatever the reader did
    before. The card dispatches nothing: the host wires its buttons.
--}}
<details
    data-ds-tool-call="{{ $state }}"
    x-data
    x-ds-keep-toggle
    @if ($open || $waiting) open @endif
    @if ($waiting) data-ds-open-required @endif
    {{ $attributes->merge(['class' => "group/tool min-w-0 rounded-panel border bg-surface text-body {$frame}"]) }}
>
    <summary @class([
        'flex cursor-pointer list-none items-center gap-2 rounded-panel px-3 py-2 hover:bg-fg/5 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'group-open/tool:rounded-b-none' => $hasBody,
    ])>
        @include('ds::partials.agent-mark', ['status' => $state, 'size' => 'sm'])
        @if ($icon)
            <x-ds::icon :name="$icon" size="4" class="shrink-0 text-fg-muted" />
        @endif
        <span class="sr-only">{{ $word }}: </span>
        <span class="shrink-0 font-mono text-meta font-medium text-fg">{{ $name }}</span>
        @if ($summary !== null && trim((string) $summary) !== '')
            <span class="min-w-0 truncate text-fg-muted">{{ $summary }}</span>
        @endif
        <span class="ms-auto flex shrink-0 items-center gap-2 ps-1">
            @if ($short !== null)
                <time datetime="{{ AgentState::isoDuration($duration) }}" class="text-meta tabular-nums text-fg-muted"><span aria-hidden="true">{{ $short }}</span><span class="sr-only">{{ AgentState::duration($duration) }}</span></time>
            @endif
            @if ($hasBody)
                <x-ds::icon name="chevron-down" variant="mini" size="4" class="text-fg-muted group-open/tool:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
            @endif
        </span>
    </summary>

    @if ($hasBody)
        <div class="flex flex-col gap-3 border-t border-border p-3">
            @if ($waiting || isset($actions))
                <div @class([
                    'flex flex-wrap items-center gap-x-3 gap-y-2',
                    '-m-3 mb-0 border-b border-warning/25 bg-warning-wash p-3' => $waiting,
                ])>
                    @if ($waiting)
                        <p class="me-auto flex items-center gap-2 font-medium text-on-warning-tint">
                            <x-ds::icon name="hand-raised" size="4" class="shrink-0" />
                            {{ $approvalText }}
                        </p>
                    @endif
                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                    @endisset
                </div>
            @endif

            @if ($hasError)
                <div class="flex items-start gap-2 rounded-control border border-danger/25 bg-danger-wash p-3 text-on-danger-tint" data-ds-tool-error>
                    <x-ds::icon name="exclamation-circle" size="4" class="mt-0.5 shrink-0" />
                    <div class="min-w-0">
                        <p class="font-semibold">{{ $errorLabel }}</p>
                        <p class="wrap-break-word">{{ $error }}</p>
                    </div>
                </div>
            @endif

            @foreach ($sections as $part => [$kind, $value, $caption])
                @php $partId = $id !== null ? "{$id}-{$part}" : null; @endphp
                @if ($kind === 'text')
                    <x-ds::code-block :code="$value" :filename="$caption" :label="$caption" :wrap="true" :maxHeight="$maxHeight" :copy="$copy" :id="$partId" />
                @elseif ($kind === 'json')
                    <x-ds::json-viewer :json="$value" :label="$caption" :maxHeight="$maxHeight" :maxNodes="$maxNodes" :copy="$copy" :id="$partId" />
                @else
                    <x-ds::json-viewer :data="$value" :label="$caption" :maxHeight="$maxHeight" :maxNodes="$maxNodes" :copy="$copy" :id="$partId" />
                @endif
            @endforeach

            @if ($truncated)
                <p class="text-meta text-fg-muted" data-ds-tool-truncated>
                    {{ $truncatedText }}
                    @if ($truncatedHref)
                        <a href="{{ $truncatedHref }}" class="rounded-chip font-medium text-fg underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $fullResultText }}</a>
                    @endif
                </p>
            @endif
        </div>
    @endif
</details>
