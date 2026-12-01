@props([
    /**
     * The suggestions, as rows: `label` (the words shown), `prompt` (the full
     * text sent; the label when left out), `icon` (a Heroicon), `description`
     * (a second line, cards only) and `href` (a link instead of a button).
     */
    'prompts' => [],
    /** chips (one line each, wrapping) | cards (icon and description, in a grid) */
    'variant' => 'chips',
    /** cards: the most columns, 1 to 4, reached as the container widens. */
    'columns' => 2,
    /** Names the list: "Suggested prompts", "Try asking". */
    'label' => 'Suggested prompts',
    /** Keep `label` as the list's name only, not shown above it. */
    'hideLabel' => false,
    /** The id of the textarea (or input) a choice is written into, and focused. Needs the script; without it, a choice is a submit. */
    'for' => null,
    /** The field name a button posts its prompt under, in the host's form. */
    'name' => 'prompt',
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-prompt');
    $variant = $variant === 'cards' ? 'cards' : 'chips';
    $columns = is_numeric($columns) ? max(1, min(4, (int) $columns)) : 2;

    /*
     * Rows may be arrays or objects, and a bare string is a label. A row
     * with no words is dropped rather than drawn as an empty button.
     */
    $rows = [];
    foreach ($prompts ?? [] as $row) {
        $row = is_string($row) ? ['label' => $row] : (array) $row;
        $text = trim((string) ($row['label'] ?? ''));
        if ($text === '') {
            continue;
        }
        $prompt = trim((string) ($row['prompt'] ?? ''));
        $rows[] = [
            'label' => $text,
            'prompt' => $prompt !== '' ? $prompt : $text,
            'icon' => filled($row['icon'] ?? null) ? (string) $row['icon'] : null,
            'description' => filled($row['description'] ?? null) ? (string) $row['description'] : null,
            'href' => filled($row['href'] ?? null) ? (string) $row['href'] : null,
        ];
    }

    $id = 'ds-sp-'.substr(md5($label.json_encode($rows)), 0, 8);

    // Literal, for the scanner. Container queries: the grid answers the
    // width it is given (a chat column, a dialog), not the window's.
    $grid = [
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 @sm:grid-cols-2',
        3 => 'grid-cols-1 @sm:grid-cols-2 @2xl:grid-cols-3',
        4 => 'grid-cols-1 @sm:grid-cols-2 @2xl:grid-cols-4',
    ][$columns];

    $ring = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';
    $ease = 'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter';

    $item = $variant === 'cards'
        ? "flex h-full w-full cursor-pointer items-start gap-3 rounded-panel border border-border bg-surface p-3 text-start shadow-raised hover:border-fg/20 hover:bg-surface-subtle {$ring} {$ease}"
        : "inline-flex max-w-full cursor-pointer items-center gap-1.5 rounded-full border border-border bg-surface px-3 py-1.5 text-start text-body text-fg-body hover:border-fg/20 hover:bg-surface-subtle hover:text-fg {$ring} {$ease}";

    /*
     * x-ds-prompt is an enhancement (test-js.mjs's ENHANCEMENTS): it writes
     * the choice into the `for` field and dispatches `select`. Without it
     * every suggestion is still a link, or a submit button posting its
     * prompt in the host's form, and that is the whole contract.
     */
    $root = $attributes->merge([
        'class' => 'flex flex-col gap-2 @container',
        'data-ds-starter-prompts' => $variant,
        'x-data' => '',
        'x-ds-prompt' => $for !== null ? e((string) $for) : '',
    ]);
@endphp

<div {{ $root }}>
    <p id="{{ $id }}" @class(['text-meta font-medium text-fg-muted', 'sr-only' => $hideLabel])>{{ $label }}</p>
    <ul aria-labelledby="{{ $id }}" @class([
        'flex flex-wrap gap-2' => $variant === 'chips',
        "grid gap-2 {$grid}" => $variant === 'cards',
    ])>
        @foreach ($rows as $row)
            @php
                $attrs = new \Illuminate\View\ComponentAttributeBag(array_filter([
                    'href' => $row['href'] !== null ? e($row['href']) : null,
                    'type' => $row['href'] === null ? 'submit' : null,
                    'name' => $row['href'] === null && filled($name) ? e((string) $name) : null,
                    'value' => $row['href'] === null ? e($row['prompt']) : null,
                    'data-ds-prompt' => e($row['prompt']),
                    'class' => $item,
                ], fn ($v) => $v !== null));
                $tag = $row['href'] !== null ? 'a' : 'button';
            @endphp
            <li @class(['flex min-w-0' => $variant === 'cards', 'max-w-full' => $variant === 'chips'])>
                <{{ $tag }} {{ $attrs }}>
                    @if ($variant === 'cards')
                        @if ($row['icon'])
                            <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-control bg-accent-tint text-on-accent-tint">
                                <x-ds::icon :name="$row['icon']" size="4" />
                            </span>
                        @endif
                        <span class="flex min-w-0 flex-col gap-0.5">
                            <span class="text-body font-medium text-fg">{{ $row['label'] }}</span>
                            @if ($row['description'])
                                <span class="line-clamp-2 text-meta text-fg-muted">{{ $row['description'] }}</span>
                            @endif
                        </span>
                    @else
                        @if ($row['icon'])
                            <x-ds::icon :name="$row['icon']" size="4" class="shrink-0 text-fg-muted" />
                        @endif
                        <span class="truncate">{{ $row['label'] }}</span>
                    @endif
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
</div>
