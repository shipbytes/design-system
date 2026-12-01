@props([
    /**
     * Who is here, in order: rows of ['name' => …, 'src' => …, 'initials' => …,
     * 'status' => online|away|busy|offline, 'activity' => 'typing…',
     * 'href' => …, 'tone' => 1–8 or a tone name, 'key' => …], arrays or
     * objects. Only `name` is needed. `tone` rings the face in the colour
     * that person's cursor or selection has elsewhere on the page; `key`
     * tells the rows apart when two people share a name.
     */
    'people' => [],
    /** Show at most this many faces, then "+K", which opens the full list. Null shows them all. */
    'max' => null,
    /** xs | sm | md | lg, as ds::avatar-group. */
    'size' => 'sm',
    /** The group's name: "On this page". Also names the full list. */
    'label' => 'People here',
    /** The real count, when `people` holds only some of them. */
    'total' => null,
    /** Makes "+K" a plain link to the full list instead of opening it in place. */
    'href' => null,
    /** Say who joins and who leaves, politely, when the list changes. Off by default: busy pages make it noise. */
    'announce' => false,
])

@php
    use Shipbytes\BladeUi\Support\Chart;

    $people = collect($people)->values();
    $size = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'sm';

    $shown = $max !== null ? $people->take(max(0, (int) $max)) : $people;
    $total = max((int) ($total ?? 0), $people->count());
    $more = $total - $shown->count();

    // Overlap, ring and chip as ds::avatar-group draws them, size for size,
    // so a stack and a group side by side match.
    $overlap = ['xs' => '-ms-1', 'sm' => '-ms-1.5', 'md' => '-ms-2', 'lg' => '-ms-2.5'][$size];
    $chip = [
        'xs' => 'size-6 text-[0.625rem]',
        'sm' => 'size-8 text-meta',
        'md' => 'size-10 text-meta',
        'lg' => 'size-12 text-body',
    ][$size];

    $statuses = ['online' => 'online', 'away' => 'away', 'busy' => 'busy', 'offline' => 'offline'];

    $person = function ($row) use ($statuses) {
        $name = (string) data_get($row, 'name', '');
        $status = $statuses[data_get($row, 'status')] ?? null;
        $activity = data_get($row, 'activity');
        $tone = data_get($row, 'tone');

        // One sentence, read by the face and shown in its tooltip.
        $said = implode(', ', array_filter([$name, $status, $activity !== null && $activity !== '' ? (string) $activity : null]));

        return [
            'name' => $name,
            'src' => data_get($row, 'src'),
            'initials' => data_get($row, 'initials'),
            'status' => $status,
            'href' => data_get($row, 'href'),
            'said' => $said,
            'ring' => $tone === null || $tone === '' ? null : (is_numeric($tone) ? Chart::colour(null, (int) $tone) : Chart::colour((string) $tone)),
            // Livewire matches the faces by this across a morph, so the
            // one that leaves is the one that animates out.
            'key' => 'ds-presence-'.substr(md5((string) (data_get($row, 'key') ?? $name.'|'.data_get($row, 'src'))), 0, 10),
        ];
    };

    $names = $people->map(fn ($row) => (string) data_get($row, 'name', ''))->values()->all();

    /*
     * Each face fans out a little on hover and focus: a transform, so the
     * layout around the stack never moves. In and out under motion-safe:
     * a face arriving starts small and clear (@starting-style, where the
     * browser has it), and one leaving is handed back by x-ds-presence for
     * the time it takes to fade.
     */
    $face = implode(' ', [
        // Each face above the one after it, the reverse of a plain stack,
        // so the status dot on its far corner is never under its neighbour.
        'relative z-[calc(50-var(--ds-i))] inline-flex shrink-0 rounded-full bg-surface ring-2 ring-surface',
        'motion-safe:transition-[translate,scale,opacity] motion-safe:duration-popover-enter motion-safe:ease-enter',
        'group-hover/stack:translate-x-[calc(var(--ds-i)*0.25rem)] group-focus-within/stack:translate-x-[calc(var(--ds-i)*0.25rem)]',
        'rtl:group-hover/stack:-translate-x-[calc(var(--ds-i)*0.25rem)] rtl:group-focus-within/stack:-translate-x-[calc(var(--ds-i)*0.25rem)]',
        'starting:not-data-ds-ghost:scale-50 starting:not-data-ds-ghost:opacity-0',
        'data-ds-leaving:scale-50 data-ds-leaving:opacity-0',
    ]);

    $chipClasses = implode(' ', [
        'inline-flex shrink-0 cursor-pointer items-center justify-center rounded-full',
        'bg-neutral-tint font-medium text-on-neutral-tint tabular-nums select-none hover:bg-border-strong',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring',
        $chip,
    ]);

    $root = $attributes->merge([
        'role' => 'group',
        'aria-label' => $label,
        'data-ds-presence' => '',
        'data-ds-presence-people' => json_encode($names, JSON_UNESCAPED_UNICODE),
        'x-data' => '',
        'x-ds-presence' => '',
        'class' => 'group/stack inline-flex items-center',
    ]);
@endphp

<div {{ $root }}>
    @foreach ($shown as $row)
        @php $p = $person($row); @endphp
        <span class="{{ $face }} {{ $loop->first ? '' : $overlap }}" style="--ds-i: {{ $loop->index }}" data-ds-presence-person="{{ $p['name'] }}" wire:key="{{ $p['key'] }}">
            <x-ds::tooltip :text="$p['said']">
                @if ($p['href'])
                    <a href="{{ $p['href'] }}" aria-label="{{ $p['said'] }}" class="relative inline-flex rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                @else
                    {{-- A face that goes nowhere still takes focus, so a
                         keyboard can bring up its tooltip; it is an image
                         named by the same words. --}}
                    <span tabindex="0" role="img" aria-label="{{ $p['said'] }}" class="relative inline-flex rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                @endif
                    <x-ds::avatar :name="$p['name']" :src="$p['src']" :initials="$p['initials']" :size="$size" :status="$p['status']" :decorative="true" />
                    @if ($p['ring'])
                        <span aria-hidden="true" class="pointer-events-none absolute -inset-0.5 rounded-full ring-2 ring-current {{ $p['ring'] }}"></span>
                    @endif
                @if ($p['href'])
                    </a>
                @else
                    </span>
                @endif
            </x-ds::tooltip>
        </span>
    @endforeach

    @if ($more > 0)
        <span class="relative inline-flex shrink-0 rounded-full bg-surface ring-2 ring-surface {{ $shown->isEmpty() ? '' : $overlap }}">
            @if ($href)
                <a href="{{ $href }}" class="{{ $chipClasses }}" aria-label="{{ $more }} more">+{{ $more }}</a>
            @else
                <x-ds::popover :label="$label" width="sm" placement="bottom-end">
                    <x-slot:trigger>
                        <button type="button" class="{{ $chipClasses }}" aria-label="{{ $more }} more">+{{ $more }}</button>
                    </x-slot:trigger>
                    <ul role="list" class="flex max-h-72 flex-col gap-1 overflow-y-auto py-1">
                        @foreach ($people as $row)
                            @php $p = $person($row); @endphp
                            <li class="flex items-center gap-2.5 px-1">
                                <x-ds::avatar :name="$p['name']" :src="$p['src']" :initials="$p['initials']" size="sm" :status="$p['status']" :decorative="true" />
                                <span class="min-w-0 flex-1">
                                    @if ($p['href'])
                                        <a href="{{ $p['href'] }}" class="block truncate rounded-chip text-body font-medium text-fg hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $p['name'] }}</a>
                                    @else
                                        <span class="block truncate text-body font-medium text-fg">{{ $p['name'] }}</span>
                                    @endif
                                    @if ($p['status'] || data_get($row, 'activity'))
                                        <span class="block truncate text-meta text-fg-muted">{{ implode(', ', array_filter([$p['status'] ? ucfirst($p['status']) : null, data_get($row, 'activity')])) }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                        @if ($total > $people->count())
                            <li class="px-1 pt-1 text-meta text-fg-muted">and {{ $total - $people->count() }} more</li>
                        @endif
                    </ul>
                </x-ds::popover>
            @endif
        </span>
    @endif

    @if ($announce)
        <span class="sr-only" aria-live="polite" data-ds-presence-live data-ds-joined=":name joined" data-ds-left=":name left"></span>
    @endif
</div>
