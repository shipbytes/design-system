@props([
    /** What the plan is for: "Answer the refund question". Names the list. */
    'title',
    /**
     * The steps as rows, instead of ds::agent-plan-step children: each an
     * array or object with `label`, `status`, and optionally `detail` and
     * `substeps` (rows of `label`, `status` and `detail`).
     */
    'steps' => null,
    /** default | compact: compact is one line, the current step and "2 of 5". */
    'variant' => 'default',
    /** The heading becomes a native disclosure's summary that folds the list away. */
    'collapsible' => false,
    /** With `collapsible`: open on first paint. */
    'open' => true,
    /** Beside the title. `:done` and `:total` are the counts. */
    'progressText' => ':done of :total done',
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    $compact = $variant === 'compact';
    $words = is_array($statusText) ? $statusText : null;

    /*
     * The step the reader is on: the one running, else the one waiting for
     * them, else the first failure, else the first still to do. None once
     * every step has finished.
     */
    $pick = function (array $states): ?int {
        foreach (['running', 'waiting', 'failed', 'pending'] as $wanted) {
            $at = array_search($wanted, $states, true);
            if ($at !== false) {
                return $at;
            }
        }

        return null;
    };

    $rows = null;
    if (is_iterable($steps)) {
        $rows = [];
        foreach ($steps as $row) {
            $sub = [];
            foreach ((array) (data_get($row, 'substeps') ?? []) as $s) {
                $sub[] = ['label' => (string) data_get($s, 'label', ''), 'status' => AgentState::normalise(data_get($s, 'status')), 'detail' => data_get($s, 'detail')];
            }
            $rows[] = ['label' => (string) data_get($row, 'label', ''), 'status' => AgentState::normalise(data_get($row, 'status')), 'detail' => data_get($row, 'detail'), 'substeps' => $sub];
        }
        $states = array_column($rows, 'status');
        $current = $pick($states);
        $items = null;
    } else {
        /*
         * Slotted steps have rendered by now, so the plan reads what they
         * left in the slot (as checklist does): each top-level step's
         * status, in order. Substeps were renamed by their step, so they
         * are not counted. The current step is marked in the HTML, before
         * any script, which is what the compact line shows.
         */
        $html = (string) $slot;
        preg_match_all('/data-ds-plan-step="([a-z]+)"/', $html, $found);
        $states = $found[1];
        $current = $pick($states);
        if ($current !== null && ! str_contains($html, 'data-ds-current')) {
            $n = -1;
            $html = preg_replace_callback('/data-ds-plan-step="([a-z]+)"/', function ($m) use (&$n, $current) {
                return ++$n === $current ? $m[0].' data-ds-current' : $m[0];
            }, $html);
        }
        $items = new \Illuminate\Support\HtmlString($html);
    }

    $done = count(array_keys($states, 'done', true));
    $total = count($states);
    $counted = str_replace([':done', ':total'], [(string) $done, (string) $total], (string) $progressText);
    $finished = $total > 0 && $current === null;

    $card = 'min-w-0 rounded-panel border border-border bg-surface text-body';
@endphp

@if ($compact)
    {{-- One line. The whole list is in the page, so the step's words and
         status are read in order; CSS shows only the current one. --}}
    <div data-ds-agent-plan data-ds-plan-compact {{ $attributes->merge(['class' => 'inline-flex w-fit max-w-full items-center gap-2 rounded-full border border-border bg-surface py-1 ps-2 pe-3 text-meta']) }}>
        @if ($finished)
            @include('ds::partials.agent-mark', ['status' => 'done', 'size' => 'sm'])
            <span class="min-w-0 truncate text-fg"><span class="sr-only">{{ AgentState::word('done', $words) }}: </span>{{ $title }}</span>
        @endif
        <ol aria-label="{{ $title }}" class="min-w-0">
            @if ($rows !== null)
                @foreach ($rows as $i => $row)
                    <x-ds::agent-plan-step :label="$row['label']" :status="$row['status']" :detail="$row['detail']" :current="$i === $current" :statusText="$words" />
                @endforeach
            @else
                {{ $items }}
            @endif
        </ol>
        @if ($total > 0)
            <span class="shrink-0 tabular-nums text-fg-muted">{{ $counted }}</span>
        @endif
    </div>
@else
    @if ($collapsible)
        {{-- A native disclosure: it folds with no script. x-ds-keep-toggle,
             an enhancement, keeps the reader's choice over a re-render. --}}
        <details data-ds-agent-plan x-data x-ds-keep-toggle @if ($open) open @endif {{ $attributes->merge(['class' => "group/plan {$card}"]) }}>
            <summary class="flex cursor-pointer list-none flex-col gap-2 rounded-panel px-4 py-3 hover:bg-fg/5 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring group-open/plan:rounded-b-none motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                <span class="flex items-center gap-3">
                    <span class="min-w-0 flex-1 truncate font-medium text-fg">{{ $title }}</span>
                    @if ($total > 0)
                        <span class="shrink-0 text-meta tabular-nums text-fg-muted">{{ $counted }}</span>
                    @endif
                    <x-ds::icon name="chevron-down" variant="mini" size="4" class="shrink-0 text-fg-muted group-open/plan:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
                </span>
                @if ($total > 0)
                    {{-- The count beside the title is the words; the bar is its picture. --}}
                    <span class="block" aria-hidden="true">
                        <x-ds::progress :value="$done" :max="$total" :label="$title" :hideLabel="true" size="sm" tone="success" />
                    </span>
                @endif
            </summary>
    @else
        <div data-ds-agent-plan {{ $attributes->merge(['class' => $card]) }}>
            <div class="flex flex-col gap-2 px-4 pt-3">
                <div class="flex items-center gap-3">
                    <p class="min-w-0 flex-1 truncate font-medium text-fg">{{ $title }}</p>
                    @if ($total > 0)
                        <span class="shrink-0 text-meta tabular-nums text-fg-muted">{{ $counted }}</span>
                    @endif
                </div>
                @if ($total > 0)
                    <x-ds::progress :value="$done" :max="$total" :label="$title" :hideLabel="true" size="sm" tone="success" />
                @endif
            </div>
    @endif
            <ol aria-label="{{ $title }}" class="flex flex-col gap-2 px-4 pt-3 pb-4">
                @if ($rows !== null)
                    @foreach ($rows as $i => $row)
                        <x-ds::agent-plan-step :label="$row['label']" :status="$row['status']" :detail="$row['detail']" :current="$i === $current" :statusText="$words">
                            @foreach ($row['substeps'] as $sub)
                                <x-ds::agent-plan-step :label="$sub['label']" :status="$sub['status']" :detail="$sub['detail']" :statusText="$words" />
                            @endforeach
                        </x-ds::agent-plan-step>
                    @endforeach
                @else
                    {{ $items }}
                @endif
            </ol>
    @if ($collapsible)
        </details>
    @else
        </div>
    @endif
@endif
