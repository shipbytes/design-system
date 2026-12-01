@props([
    /** The value to show: an array, an object (JsonSerializable and Arrayable too) or a scalar. Give this or `json`. */
    'data' => null,
    /** Or a JSON string, decoded on the server. Invalid JSON shows the parser's error and the text as it came. */
    'json' => null,
    /** How many levels open at first: 1 opens the top, 0 none, true all of them. */
    'expand' => 1,
    /** The viewer's name: the header's words, and the scroll region's name. */
    'label' => 'JSON',
    /** A copy button in the header for the whole document, and, with the script, copy actions on every node. Needs Alpine and the package's script. */
    'copy' => true,
    /** At most this many lines tall; the rest scrolls inside. */
    'maxHeight' => null,
    /** What the document is called in a copied path ("data" makes data.items[3].id) and on its top row. */
    'rootName' => null,
    /** Object keys in alphabetical order, rather than as they came. */
    'sortKeys' => false,
    /** Strings longer than this many characters are cut, with a "Show more". Null never cuts. */
    'truncate' => 200,
    /** Items shown in one object or array; the rest wait behind "Show N more". Null shows all. */
    'maxItems' => 100,
    /** The most nodes drawn. Past it, nodes are drawn closed, with nothing inside them in the page. */
    'maxNodes' => 2000,
    /** Make http and https addresses in strings links, opening in a new tab. */
    'linkify' => false,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-json');
    use Shipbytes\BladeUi\Support\Json;

    if ($json !== null && $data !== null) {
        throw new \InvalidArgumentException(
            'ds::json-viewer takes `data` (a PHP value) or `json` (a string, decoded here), not both.'
        );
    }

    $error = null;
    if ($json !== null) {
        [$value, $error] = Json::decode((string) $json);
    } else {
        $value = $data;
    }
    $value = $error === null ? Json::normalise($value, (bool) $sortKeys) : null;
    $text = $error === null ? Json::text($value) : (string) $json;

    $whole = $expand === true || $expand === 'true' || $expand === 'all';
    $options = [
        'expand' => $whole ? true : max(0, (int) $expand),
        'truncate' => is_numeric($truncate) && (int) $truncate > 0 ? (int) $truncate : null,
        'maxItems' => is_numeric($maxItems) && (int) $maxItems > 0 ? (int) $maxItems : null,
        'maxNodes' => max(1, (int) $maxNodes),
        'linkify' => (bool) $linkify,
        'rootName' => $rootName !== null && $rootName !== '' ? (string) $rootName : null,
    ];

    $max = is_numeric($maxHeight) && (int) $maxHeight > 0 ? (int) $maxHeight : null;

    // Hashed from the document, not random, so a Livewire morph patches the
    // viewer rather than replacing it.
    $id = $attributes->get('id') ?? 'ds-json-'.substr(md5($label.$text), 0, 8);

    $body = implode(' ', [
        'block overflow-auto px-2 py-2 font-mono text-body text-(--ds-code-fg)',
        'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring',
        // 1.5rem a line is text-body's line height; 1rem more is py-2.
        $max !== null ? 'max-h-[calc(var(--ds-json-lines)*1.5rem+1rem)]' : '',
    ]);

    $swap = \Shipbytes\BladeUi\Support\Swap::recipe();
    $action = 'group/swap grid size-6 cursor-pointer place-items-center rounded-chip text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-focus-ring';
@endphp

{{-- data-ds-code: the code block's token colours, which theme.css sets on
     that attribute. x-ds-json is an enhancement: without it every node
     still opens and closes, being a native details. --}}
<figure
    data-ds-code
    data-ds-json
    @if ($options['rootName'] !== null) data-ds-json-root="{{ $options['rootName'] }}" @endif
    x-data
    x-ds-json
    id="{{ $id }}"
    {{ $attributes->except('id')->merge(['class' => 'relative min-w-0 overflow-hidden rounded-panel border border-border bg-(--ds-code-bg) text-fg-body']) }}
>
    <figcaption class="flex min-h-10 items-center gap-1 border-b border-border py-1.5 ps-4 pe-1.5">
        <span class="min-w-0 truncate text-meta font-medium text-fg">{{ $label }}</span>
        <span class="ms-auto flex shrink-0 items-center gap-1">
            @if ($error === null)
                {{-- hidden until x-ds-json shows them: without the script
                     there is nothing to press them with. --}}
                <x-ds::button variant="ghost" size="sm" hidden data-ds-json-expand>Expand all</x-ds::button>
                <x-ds::button variant="ghost" size="sm" hidden data-ds-json-collapse>Collapse all</x-ds::button>
            @endif
            @if ($copy)
                <x-ds::copy-button :target="$id.'-source'" label="Copy JSON" :iconOnly="true" variant="ghost" size="sm" />
            @endif
        </span>
    </figcaption>

    {{-- dir=ltr because JSON reads left to right on a right-to-left page
         too; tabindex so a keyboard can scroll it. --}}
    <div id="{{ $id }}-body" role="region" aria-label="{{ $label }}" tabindex="0" dir="ltr" class="{{ $body }}" @if ($max !== null) style="--ds-json-lines: {{ $max }}" @endif>
        @if ($error !== null)
            <p class="font-sans text-body text-danger">Not valid JSON: {{ $error }}</p>
            <pre class="mt-2 whitespace-pre-wrap break-all">{{ $json }}</pre>
        @else
            <ul role="list">{!! Json::render($value, $options) !!}</ul>
        @endif

        @if ($copy && $error === null)
            {{-- One bar, moved by x-ds-json to the row under the pointer or
                 holding focus. Hidden without the script. --}}
            <span data-ds-json-actions hidden class="absolute end-1 top-0 z-10 flex items-center gap-px rounded-chip border border-border bg-surface p-px font-sans shadow-raised">
                <button type="button" data-ds-json-copy="value" title="Copy value" class="{{ $action }}">
                    <span class="sr-only">Copy value</span>
                    <span class="{{ $swap['stack'] }}" aria-hidden="true">
                        <span class="{{ $swap['rest'] }} flex"><x-ds::icon name="clipboard-document" variant="micro" size="4" /></span>
                        <span class="{{ $swap['swapped'] }} flex"><x-ds::icon name="check" variant="micro" size="4" /></span>
                    </span>
                </button>
                <button type="button" data-ds-json-copy="path" title="Copy path" class="{{ $action }}">
                    <span class="sr-only">Copy path</span>
                    <span class="{{ $swap['stack'] }}" aria-hidden="true">
                        <span class="{{ $swap['rest'] }} flex"><x-ds::icon name="link" variant="micro" size="4" /></span>
                        <span class="{{ $swap['swapped'] }} flex"><x-ds::icon name="check" variant="micro" size="4" /></span>
                    </span>
                </button>
            </span>
        @endif
    </div>

    @if ($copy)
        {{-- What the copy button and the node actions read. Text, never
             parsed as markup: escaped like everything else. --}}
        <pre hidden id="{{ $id }}-source" data-ds-json-source>{{ $text }}</pre>
        <span class="sr-only" aria-live="polite" data-ds-json-status data-ds-json-copied="Copied"></span>
    @endif
</figure>
