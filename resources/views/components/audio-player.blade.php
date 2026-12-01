@props([
    /** The recording's URL. Or `sources`. */
    'src' => null,
    /** Rows of `src` and `type`, for the browser to pick the first it can play. */
    'sources' => [],
    /** Rows of `src`, `kind` (captions), `srclang`, `label` and `default`: passed through as track elements. */
    'tracks' => [],
    /** What it is: names the player, and goes to the system's media controls. */
    'title' => null,
    /** Who: for the system's media controls. */
    'artist' => null,
    /** Names the player when there is no title. */
    'label' => __('ds::script.audio.label'),
    /** In seconds, when the host knows it: shown before the file's own is read. */
    'duration' => null,
    /** Peaks the host computed (any scale, one per bar), drawn as bars the playing part lights. */
    'waveform' => null,
    /** Rows of `start`, `end` (seconds), `text` and optionally `speaker`: a transcript that follows along. */
    'cues' => [],
    /** full | compact (one row, for a chat bubble) */
    'variant' => 'full',
    /** What the speed button steps through. */
    'speeds' => [0.75, 1, 1.25, 1.5, 2],
    /** A download link: true for `src`, or a URL. */
    'download' => false,
    /** Plays alongside the others instead of pausing them. */
    'independent' => false,
    /** none | metadata | auto */
    'preload' => 'metadata',
])

@php
    $variant = $variant === 'compact' ? 'compact' : 'full';
    $preload = in_array($preload, ['none', 'metadata', 'auto'], true) ? $preload : 'metadata';
    $name = $title ?? $label;
    $length = is_numeric($duration) && $duration > 0 ? (float) $duration : 0.0;

    // Mirrored by spoken() and clock() in behaviours/audio.js, so the words
    // and the times read the same before the script and after.
    $units = \Shipbytes\BladeUi\Support\Words::of('script.audio.units');
    $spoken = function (float $seconds) use ($units): string {
        $s = max(0, (int) floor($seconds));
        $part = fn (int $n, array $u) => $n.' '.($n === 1 ? $u[0] : $u[1]);
        [$h, $m, $r] = [intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60];

        return implode(' ', array_filter([
            $h ? $part($h, $units['hour']) : null,
            $m ? $part($m, $units['minute']) : null,
            $r || $s === 0 ? $part($r, $units['second']) : null,
        ]));
    };
    $clock = function (float $seconds): string {
        $s = max(0, (int) floor($seconds));
        $m = intdiv($s % 3600, 60);

        return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), $m, $s % 60) : sprintf('%d:%02d', $m, $s % 60);
    };

    $said = \Shipbytes\BladeUi\Support\Words::of('script.audio.words');
    $words = ['play' => $said['play'], 'pause' => $said['pause'], 'of' => $said['of'], 'units' => $units, 'error' => $said['error']];
    $speeds = array_values(array_filter(array_map(fn ($s) => is_numeric($s) ? (float) $s : null, (array) $speeds)));
    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsAudio', array_filter([
        'duration' => $length ?: null,
        'speeds' => $speeds ?: [1.0],
        'independent' => (bool) $independent,
        'title' => $title,
        'artist' => $artist,
        'words' => $words,
    ], fn ($v) => $v !== null));

    /*
     * The waveform: each peak against the tallest, at least a sliver so a
     * silence still reads as part of the recording. Drawn twice, the second
     * copy clipped to the played part by --ds-audio-at, which the script
     * sets: the colour change needs no class and no script per bar.
     */
    $peaks = array_values(array_filter((array) ($waveform ?? []), 'is_numeric'));
    $tallest = $peaks ? max(array_map('abs', $peaks)) ?: 1 : 1;
    $bars = array_map(fn ($p) => max(6, round(abs((float) $p) / $tallest * 100, 1)), $peaks);

    $cues = array_values(array_filter(array_map(fn ($c) => (array) $c, (array) $cues), fn ($c) => is_numeric($c['start'] ?? null) && isset($c['text'])));

    $downloadUrl = $download === true ? ($src ?? ($sources[0]['src'] ?? null)) : (is_string($download) && $download !== '' ? $download : null);

    $ring = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';
    $button = "grid shrink-0 cursor-pointer place-items-center rounded-full text-fg-muted motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-fg/10 hover:text-fg {$ring}";
    $compact = $variant === 'compact';

    // A played part's clip from the reading start, so it grows the right way
    // in a right-to-left page as well.
    $played = '[clip-path:inset(0_calc((1-var(--ds-audio-at,0))*100%)_0_0)] rtl:[clip-path:inset(0_0_0_calc((1-var(--ds-audio-at,0))*100%))]';
@endphp

<div
    x-data="{{ $state }}"
    role="group"
    aria-label="{{ $name }}"
    data-ds-audio="{{ $variant }}"
    {{ $attributes->merge(['class' => 'group/audio '.($compact ? 'flex flex-col gap-2' : 'flex flex-col gap-3 rounded-panel border border-border bg-surface p-4')]) }}
>
    @if ($title && ! $compact)
        <div class="min-w-0">
            <p class="truncate text-body font-medium text-fg">{{ $title }}</p>
            @if ($artist)
                <p class="truncate text-meta text-fg-muted">{{ $artist }}</p>
            @endif
        </div>
    @endif

    {{-- The browser's own player, which is all there is without the script.
         The script takes its controls away and shows the ones below. --}}
    <audio controls preload="{{ $preload }}" class="w-full group-data-ds-ready/audio:hidden" data-ds-audio-media @if ($src) src="{{ $src }}" @endif>
        @foreach ((array) $sources as $source)
            @php $source = (array) $source; @endphp
            <source src="{{ $source['src'] ?? '' }}" @if (! empty($source['type'])) type="{{ $source['type'] }}" @endif />
        @endforeach
        @foreach ((array) $tracks as $track)
            @php $track = (array) $track; @endphp
            <track src="{{ $track['src'] ?? '' }}" kind="{{ $track['kind'] ?? 'captions' }}" @if (! empty($track['srclang'])) srclang="{{ $track['srclang'] }}" @endif @if (! empty($track['label'])) label="{{ $track['label'] }}" @endif @if (! empty($track['default'])) default @endif />
        @endforeach
    </audio>

    <div class="hidden items-center gap-1 group-data-ds-ready/audio:flex {{ $compact ? '' : 'flex-wrap' }}" data-ds-audio-ui>
        <button type="button" class="{{ $button }} {{ $compact ? 'size-9 bg-fg/5' : 'order-3 size-11 bg-surface-inverse text-on-inverse hover:bg-surface-inverse-hover hover:text-on-inverse' }}" aria-label="{{ $words['play'] }}" data-ds-audio-play>
            <x-ds::icon name="play" variant="solid" :size="$compact ? 4 : 5" class="translate-x-px group-data-ds-playing/audio:hidden" />
            <x-ds::icon name="pause" variant="solid" :size="$compact ? 4 : 5" class="hidden group-data-ds-playing/audio:block" />
        </button>

        @if (! $compact)
            <button type="button" class="{{ $button }} order-2 ms-auto size-9" aria-label="{{ __('ds::script.audio.back') }}" data-ds-audio-skip="-10">
                <x-ds::icon name="arrow-uturn-left" size="5" />
            </button>
            <button type="button" class="{{ $button }} order-4 me-auto size-9" aria-label="{{ __('ds::script.audio.forward') }}" data-ds-audio-skip="10">
                <x-ds::icon name="arrow-uturn-right" size="5" />
            </button>
        @endif

        {{-- The scrubber: a native range, see-through, over what is drawn,
             so the keys and a screen reader get a real slider. Its ring is
             drawn on the box around it. --}}
        <div class="relative min-w-0 rounded-control has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-focus-ring {{ $compact ? 'h-9 flex-1' : 'order-1 mb-1 h-10 w-full basis-full' }}">
            @if ($bars)
                <div class="pointer-events-none absolute inset-0 flex items-center gap-px" aria-hidden="true">
                    @foreach ($bars as $height)
                        <span class="min-w-px flex-1 rounded-full bg-fg/15" style="height: {{ $height }}%"></span>
                    @endforeach
                </div>
                <div class="pointer-events-none absolute inset-0 flex items-center gap-px {{ $played }}" aria-hidden="true">
                    @foreach ($bars as $height)
                        <span class="min-w-px flex-1 rounded-full bg-fg" style="height: {{ $height }}%"></span>
                    @endforeach
                </div>
            @else
                <div class="pointer-events-none absolute inset-x-0 top-1/2 h-1 -translate-y-1/2 rounded-full bg-fg/15" aria-hidden="true">
                    <div class="h-full rounded-full bg-fg {{ $played }}"></div>
                </div>
            @endif
            <input
                type="range"
                min="0"
                max="{{ $length }}"
                step="any"
                value="0"
                aria-label="{{ __('ds::script.audio.seek') }}"
                aria-valuetext="{{ $length ? $spoken(0).' of '.$spoken($length) : $spoken(0) }}"
                class="absolute inset-0 size-full cursor-pointer appearance-none opacity-0"
                data-ds-audio-seek
            />
        </div>

        {{-- For the eye; the scrubber says both in words. --}}
        @if ($compact)
            <span class="w-12 shrink-0 text-end text-meta tabular-nums text-fg-muted" aria-hidden="true" data-ds-audio-remaining>&minus;{{ $clock($length) }}</span>
        @else
            <div class="order-1 -mt-2 mb-1 flex w-full basis-full justify-between text-meta tabular-nums text-fg-muted" aria-hidden="true">
                <span data-ds-audio-elapsed>0:00</span>
                <span data-ds-audio-remaining>&minus;{{ $clock($length) }}</span>
            </div>
        @endif

        <button type="button" class="{{ $button }} {{ $compact ? 'h-9 min-w-9 px-1.5' : 'order-1 h-9 min-w-12 px-2' }} text-meta font-semibold tabular-nums" data-ds-audio-speed>
            <span class="sr-only">{{ __('ds::script.audio.speed') }} </span><span data-ds-audio-rate>1&times;</span>
        </button>

        @if (! $compact)
            {{-- Not on a touch screen, whose own buttons set the volume (and
                 where a page cannot, on iOS). --}}
            <div class="order-5 flex items-center gap-1 pointer-coarse:hidden">
                <button type="button" class="{{ $button }} size-9" aria-label="{{ __('ds::script.audio.mute') }}" aria-pressed="false" data-ds-audio-mute>
                    <x-ds::icon name="speaker-wave" size="5" class="in-aria-pressed:hidden" />
                    <x-ds::icon name="speaker-x-mark" size="5" class="hidden in-aria-pressed:block" />
                </button>
                {{-- As tall as the buttons, with the ring inside its own box. --}}
                <input type="range" min="0" max="1" step="0.05" value="1" aria-label="{{ __('ds::script.audio.volume') }}" class="h-9 w-20 cursor-pointer rounded-control px-1 accent-fg focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring" data-ds-audio-volume />
            </div>
        @endif

        @if ($downloadUrl)
            <a href="{{ $downloadUrl }}" download class="{{ $button }} {{ $compact ? 'size-9' : 'order-6 size-9' }}" aria-label="{{ __('ds::script.audio.download') }}">
                <x-ds::icon name="arrow-down-tray" size="5" />
            </a>
        @endif
    </div>

    <p role="status" class="text-meta text-danger empty:sr-only" data-ds-audio-error></p>

    @if ($cues || isset($transcript))
        {{-- A plain list without the script; with it, the line playing is
             marked and a press on a line plays from there. --}}
        <div class="relative max-h-64 overflow-y-auto rounded-control border border-border" data-ds-audio-cues>
            @if ($cues)
                <ol class="divide-y divide-divider" aria-label="{{ __('ds::script.audio.transcript') }}">
                    @foreach ($cues as $cue)
                        <li class="group/cue flex gap-3 px-3 py-2 text-body text-fg-body group-data-ds-ready/audio:cursor-pointer group-data-ds-ready/audio:hover:bg-surface-subtle aria-[current=true]:bg-accent-tint aria-[current=true]:text-fg" data-ds-audio-cue data-start="{{ (float) $cue['start'] }}" @if (is_numeric($cue['end'] ?? null)) data-end="{{ (float) $cue['end'] }}" @endif>
                            <span class="w-12 shrink-0 text-meta tabular-nums text-fg-muted group-data-ds-ready/audio:hidden">{{ $clock((float) $cue['start']) }}</span>
                            <button type="button" class="hidden w-12 shrink-0 cursor-pointer self-start rounded-chip text-start text-meta tabular-nums text-accent group-aria-[current=true]/cue:text-fg group-data-ds-ready/audio:block {{ $ring }}" aria-label="Play from {{ $spoken((float) $cue['start']) }}">{{ $clock((float) $cue['start']) }}</button>
                            <span class="min-w-0">
                                @if (! empty($cue['speaker']))
                                    <span class="font-semibold text-fg">{{ $cue['speaker'] }}:</span>
                                @endif
                                {{ $cue['text'] }}
                            </span>
                        </li>
                    @endforeach
                </ol>
            @else
                {{ $transcript }}
            @endif
        </div>
    @endif
</div>
