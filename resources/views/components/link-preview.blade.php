@props([
    /** The page the preview is of. Only an http or https URL becomes a link; anything else is shown as text. */
    'url' => null,
    'title' => null,
    'description' => null,
    /** The page's image (og:image). Proxy it through your own host where you can. */
    'image' => null,
    /** The site's name (og:site_name); the domain is shown without it. */
    'site' => null,
    'favicon' => null,
    'author' => null,
    /** A date string, or a DateTimeInterface, shown as "3 Dec 2026". */
    'publishedAt' => null,
    /** row (thumbnail at the side) | card (image on top) | compact (one line) */
    'variant' => 'row',
    /** The host is fetching the metadata: a skeleton in its place. */
    'loading' => false,
    /** Fetching failed: a plain link showing the domain. */
    'failed' => false,
    /** Where the link opens: _blank, or _self (or empty) for the same tab. */
    'target' => '_blank',
    /** A remove button, for a preview in a composer: dispatches `dismiss` and hides the preview. Needs the script. */
    'dismiss' => false,
    'dismissLabel' => 'Remove preview',
])

@php
    $variant = in_array($variant, ['row', 'card', 'compact'], true) ? $variant : 'row';

    /*
     * The URL is the host's data and usually a stranger's: `javascript:` in
     * an href runs on a click, and `data:` can carry a page. Only http and
     * https are links. Leading space and control characters are cut first,
     * as a browser would before reading the scheme.
     */
    $raw = trim(preg_replace('/[\x00-\x20]+/', ' ', (string) $url));
    $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));
    $host = strtolower((string) parse_url($raw, PHP_URL_HOST));
    $safe = in_array($scheme, ['http', 'https'], true) && $host !== '';
    $domain = $safe ? preg_replace('/^www\./', '', $host) : $raw;

    // An image may also be on the host's own path or a data: image.
    $picture = function ($src) {
        $src = trim((string) $src);
        $s = strtolower((string) parse_url($src, PHP_URL_SCHEME));

        return $src !== '' && ($s === '' || in_array($s, ['http', 'https'], true) || str_starts_with(strtolower($src), 'data:image/')) ? $src : null;
    };
    $image = $picture($image);
    $favicon = $picture($favicon);

    $date = null;
    if ($publishedAt instanceof \DateTimeInterface) {
        $date = $publishedAt->format('j M Y');
    } elseif (is_string($publishedAt) && $publishedAt !== '' && strtotime($publishedAt) !== false) {
        $date = date('j M Y', strtotime($publishedAt));
    }
    $meta = implode(' · ', array_filter([$author, $date]));

    $title = $title !== null && trim((string) $title) !== '' ? (string) $title : null;
    $id = 'ds-lp-'.substr(md5($raw.'|'.$title), 0, 8);
    // A null bound in Blade falls back to the default, so the same tab is
    // asked for as _self or an empty string, and then no target is written.
    $target = in_array($target, [null, '', '_self'], true) ? null : (string) $target;
    $newTab = $safe && $target === '_blank';

    $root = $attributes->merge(array_filter([
        'class' => implode(' ', array_filter([
            'relative',
            $variant === 'compact' ? 'inline-flex max-w-full' : 'flex',
            $dismiss ? 'data-[ds-state=dismissed]:hidden' : null,
        ])),
        'data-ds-link-preview' => $variant,
        // The ✕ is the announcement bar's: dsDismiss marks the root and
        // dispatches `dismiss`, and the button shows only once it has started.
        'data-ds-dismissible' => $dismiss ? true : null,
        'x-data' => $dismiss ? (string) \Shipbytes\BladeUi\Support\Behaviour::data('dsDismiss') : null,
        'x-bind:data-ds-state' => $dismiss ? "typeof \$data.dsDismissed === 'boolean' ? (\$data.dsDismissed ? 'dismissed' : 'shown') : null" : null,
    ], fn ($v) => $v !== null));

    $ring = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';

    $box = implode(' ', array_filter([
        'flex min-w-0 flex-1 overflow-hidden rounded-panel border border-border bg-surface text-start',
        $variant === 'card' ? 'flex-col' : null,
        $variant === 'compact' ? 'items-center gap-2 px-3 py-2' : null,
        $variant === 'row' ? 'items-stretch' : null,
        $safe ? "motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle {$ring}" : null,
        // Room for the ✕ beside text; over an image it brings its own ground.
        $dismiss && ($variant === 'compact' || ! $image) ? 'pe-8' : null,
    ]));

    // Behind the image, so one that fails to load (and, with an empty alt,
    // draws nothing) leaves a placeholder rather than a hole: no script.
    $frame = implode(' ', [
        'relative grid shrink-0 place-items-center overflow-hidden bg-surface-subtle text-fg-subtle',
        $variant === 'card' ? 'aspect-[1.91/1] w-full border-b border-border' : 'aspect-square w-24 border-s border-border sm:w-28',
    ]);

    // The whole card is one link, named by its title and domain and
    // described by its description, rather than read out end to end.
    $link = new \Illuminate\View\ComponentAttributeBag(array_filter([
        'href' => e($raw),
        'rel' => 'noopener noreferrer',
        'target' => $target ? e($target) : null,
        'aria-labelledby' => "{$id}-title {$id}-domain".($newTab ? " {$id}-tab" : ''),
        'aria-describedby' => $description && $variant !== 'compact' ? "{$id}-desc" : null,
        'class' => $box,
    ], fn ($v) => $v !== null));
@endphp

<div {{ $root }}>
@if ($failed)
    {{-- Nothing to show but where it goes. --}}
    @if ($safe)
        <a href="{{ $raw }}" rel="noopener noreferrer" @if ($target) target="{{ $target }}" @endif class="inline-flex max-w-full items-center gap-1.5 rounded-chip text-body text-accent underline underline-offset-2 hover:no-underline {{ $ring }}">
            <x-ds::icon name="link" size="4" class="shrink-0" />
            <span class="truncate">{{ $domain }}</span>
            @if ($newTab)<span class="sr-only">, opens in a new tab</span>@endif
        </a>
    @else
        <span class="inline-flex max-w-full items-center gap-1.5 text-body text-fg-muted">
            <x-ds::icon name="link" size="4" class="shrink-0" />
            <span class="truncate">{{ $domain }}</span>
        </span>
    @endif
@else
    @if ($loading)
    <x-ds::skeleton-swap :loaded="false" class="min-w-0 flex-1">
        <x-slot:placeholder>
            <div class="flex w-full overflow-hidden rounded-panel border border-border bg-surface {{ $variant === 'card' ? 'flex-col' : '' }}">
                @if ($variant === 'card')
                    <x-ds::skeleton variant="block" size="lg" />
                @endif
                <div class="flex min-w-0 flex-1 flex-col gap-2 {{ $variant === 'compact' ? 'px-3 py-2.5' : 'p-3' }}">
                    <x-ds::skeleton :lines="$variant === 'compact' ? 1 : 3" />
                </div>
                @if ($variant === 'row')
                    <div class="w-24 shrink-0 sm:w-28"><x-ds::skeleton variant="block" class="h-full" /></div>
                @endif
            </div>
        </x-slot:placeholder>
        @include('ds::partials.link-preview-card')
    </x-ds::skeleton-swap>
    @else
        @include('ds::partials.link-preview-card')
    @endif
@endif

@if ($dismiss)
    <button
        type="button"
        class="invisible absolute end-1.5 top-1.5 grid size-7 cursor-pointer place-items-center rounded-full bg-surface/90 text-fg-muted shadow-raised in-data-[ds-state]:visible motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface hover:text-fg {{ $ring }}"
        aria-label="{{ $dismissLabel }}"
        data-ds-dismiss
    >
        <x-ds::icon name="x-mark" size="4" />
    </button>
@endif
</div>
