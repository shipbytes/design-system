@props([
    /** What the host calls this file: sent back in every event's detail. */
    'id' => null,
    'name',
    /** Bytes. */
    'size' => null,
    /** 0–100, or null while it is not known (an indeterminate bar). Drawn only while uploading. */
    'progress' => null,
    /** queued | uploading | done | failed */
    'status' => 'done',
    /** Why it failed. */
    'error' => null,
    /** The uploaded file: the name links to it. */
    'href' => null,
    /** An image URL for the thumbnail. */
    'thumbnail' => null,
    /** Offer Remove on a finished or failed file. */
    'removable' => true,
    'removeLabel' => __('ds::forms.remove'),
    'retryLabel' => __('ds::forms.file-upload.retry'),
    'cancelLabel' => __('ds::forms.cancel'),
    /** [status => words]: queued, uploading, done, failed. */
    'statusText' => [],
])

@php
    $status = in_array($status, ['queued', 'uploading', 'done', 'failed'], true) ? $status : 'done';
    $words = array_merge(\Shipbytes\BladeUi\Support\Words::of('forms.file-upload.status'), (array) $statusText);
    $percent = is_numeric($progress) ? (int) round(min(max((float) $progress, 0), 100)) : null;

    // The file-upload's own chip writes sizes this way; the two agree.
    $bytes = is_numeric($size) ? (int) $size : null;
    $sizeText = $bytes === null ? null : ($bytes < 1024 * 1024
        ? max(1, (int) round($bytes / 1024)).' KB'
        : number_format($bytes / 1024 / 1024, 1).' MB');

    $detail = json_encode(['id' => $id, 'name' => $name]);

    $buttons = array_filter([
        'retry' => $status === 'failed' ? ['arrow-path', $retryLabel] : null,
        // `cancel-upload`, not `cancel`: the file input's own `cancel` (a
        // dialog closed with nothing chosen) bubbles through the same
        // ancestors.
        'cancel-upload' => in_array($status, ['queued', 'uploading'], true) ? ['x-mark', $cancelLabel] : null,
        'remove' => $removable && in_array($status, ['done', 'failed'], true) ? ['trash', $removeLabel] : null,
    ]);

    $state = $buttons ? \Shipbytes\BladeUi\Support\Behaviour::data('dsEmit') : null;

    // Read once per file, when it finishes or fails: a polite status of its
    // own, empty until then, so a percentage never speaks.
    $said = match ($status) {
        'done' => "{$name}: {$words['done']}",
        'failed' => "{$name}: {$words['failed']}".($error ? ". {$error}" : ''),
        default => '',
    };
@endphp

<li
    @if ($state) x-data="{{ $state }}" @endif
    data-ds-upload-status="{{ $status }}"
    {{ $attributes->class([
        'flex items-center gap-3 rounded-control border bg-surface px-3 py-2',
        $status === 'failed' ? 'border-danger' : 'border-border',
    ]) }}
>
    @if ($thumbnail)
        <img src="{{ $thumbnail }}" alt="" class="size-9 shrink-0 rounded-chip object-cover" />
    @else
        <span @class([
            'flex size-9 shrink-0 items-center justify-center rounded-chip',
            'bg-danger-tint text-on-danger-tint' => $status === 'failed',
            'bg-neutral-tint text-on-neutral-tint' => $status !== 'failed',
        ])>
            <x-ds::icon :name="$status === 'failed' ? 'exclamation-triangle' : 'document-text'" size="4" />
        </span>
    @endif

    <span class="min-w-0 flex-1">
        @if ($href && $status === 'done')
            <a href="{{ $href }}" class="block truncate rounded-chip text-body text-fg underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $name }}</a>
        @else
            <span class="block truncate text-body text-fg">{{ $name }}</span>
        @endif

        {{-- The visible state, hidden from assistive technology: the bar
             carries the percentage and the status below says the outcome,
             each once. --}}
        <span aria-hidden="true" @class([
            'flex items-center gap-1.5 text-meta tabular-nums',
            'text-danger' => $status === 'failed',
            'text-fg-muted' => $status !== 'failed',
        ])>
            @if ($status === 'done')<x-ds::icon name="check-circle" variant="mini" size="3.5" class="text-success" />@endif
            <span>{{ $words[$status] }}</span>
            @if ($status === 'uploading' && $percent !== null)<span>· {{ $percent }}%</span>@endif
            @if ($sizeText)<span>· {{ $sizeText }}</span>@endif
        </span>

        @if ($status === 'failed' && $error)
            <span aria-hidden="true" class="block text-meta text-danger">{{ $error }}</span>
        @endif

        @if ($status === 'uploading')
            <x-ds::progress :value="$percent" :label="$name" :hideLabel="true" size="sm" tone="accent" class="mt-1.5" />
        @endif

        <span role="status" class="sr-only">{{ $said }}</span>
    </span>

    @foreach ($buttons as $event => [$icon, $text])
        <button
            type="button"
            data-ds-emit="{{ $event }}"
            data-ds-emit-detail="{{ $detail }}"
            aria-label="{{ $text }} {{ $name }}"
            title="{{ $text }}"
            class="shrink-0 rounded-control p-1.5 text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring"
        >
            <x-ds::icon :name="$icon" size="4" />
        </button>
    @endforeach
</li>
