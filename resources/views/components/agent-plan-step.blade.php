@props([
    /** The step, in words: "Read the refund policy". */
    'label',
    /** pending | running | done | failed | cancelled | waiting */
    'status' => 'pending',
    /** A quieter line under it. A failed step's is drawn in the danger colour: say why. */
    'detail' => null,
    /** The step the reader is on, when nothing is running. The plan finds it itself; set by the plan for `steps` rows. */
    'current' => false,
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    use Shipbytes\BladeUi\Support\AgentState;

    $state = AgentState::normalise($status);
    $word = AgentState::word($state, is_array($statusText) ? $statusText : null);

    /*
     * Substeps are steps in this one's slot, rendered before it runs. Their
     * marks are renamed here, so the plan around counts and orders its own
     * steps only: one level of nesting, the way the plan reads it.
     */
    $substeps = trim((string) $slot) !== ''
        ? new \Illuminate\Support\HtmlString(str_replace('data-ds-plan-step="', 'data-ds-plan-substep="', (string) $slot))
        : null;

    $text = match ($state) {
        'done' => 'text-fg-muted line-through decoration-fg-muted/60',
        'cancelled' => 'text-fg-muted line-through decoration-fg-muted/60',
        'running' => 'font-medium text-fg',
        'pending' => 'text-fg-body',
        default => 'text-fg',
    };
@endphp

{{--
    The status in words before the label, for a screen reader; the mark is
    a picture of it. The running step is aria-current="step". In the
    compact plan only the current step shows, from CSS (data-ds-current,
    which the plan writes), and its detail and substeps fold away.
--}}
<li
    data-ds-plan-step="{{ $state }}"
    @if ($state === 'running') aria-current="step" @endif
    @if ($current) data-ds-current @endif
    {{ $attributes->class(['flex min-w-0 items-start gap-2.5 in-data-[ds-plan-compact]:items-center in-data-[ds-plan-compact]:gap-2 in-data-[ds-plan-compact]:not-data-[ds-current]:hidden']) }}
>
    <span class="flex h-6 shrink-0 items-center in-data-[ds-plan-compact]:h-auto">
        @include('ds::partials.agent-mark', ['status' => $state, 'size' => 'sm'])
    </span>
    <div class="min-w-0 flex-1">
        <p class="min-w-0 wrap-break-word in-data-[ds-plan-compact]:truncate">
            <span class="sr-only">{{ $word }}: </span><span class="{{ $text }}">{{ $label }}</span>
        </p>
        @if ($detail !== null && trim((string) $detail) !== '')
            <p @class([
                'text-meta wrap-break-word in-data-[ds-plan-compact]:hidden',
                'text-danger' => $state === 'failed',
                'text-fg-muted' => $state !== 'failed',
            ])>{{ $detail }}</p>
        @endif
        @if ($substeps)
            <ol class="mt-1.5 flex flex-col gap-1.5 in-data-[ds-plan-compact]:hidden">
                {{ $substeps }}
            </ol>
        @endif
    </div>
</li>
