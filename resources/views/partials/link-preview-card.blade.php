{{-- ds::link-preview's card, drawn in and out of its skeleton-swap: the
     whole card one link when the URL is http or https, else a box. --}}
@if ($safe)<a {{ $link }}>@else<div class="{{ $box }}">@endif
    @if ($variant === 'compact')
        @if ($favicon)
            <img src="{{ $favicon }}" alt="" width="16" height="16" loading="lazy" referrerpolicy="no-referrer" class="size-4 shrink-0 rounded-[3px]" />
        @else
            <x-ds::icon name="link" size="4" class="shrink-0 text-fg-muted" />
        @endif
        <span id="{{ $id }}-title" class="min-w-0 truncate text-body font-medium text-fg">{{ $title ?? $domain }}</span>
        <span id="{{ $id }}-domain" class="shrink-0 text-meta text-fg-muted">{{ $title ? $domain : '' }}</span>
    @else
        @if ($image && $variant === 'card')
            <span class="{{ $frame }}" aria-hidden="true">
                <x-ds::icon name="photo" size="6" />
                <img src="{{ $image }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="absolute inset-0 size-full object-cover" />
            </span>
        @endif
        <span class="flex min-w-0 flex-1 flex-col gap-1 p-3">
            <span class="flex min-w-0 items-center gap-1.5 text-meta text-fg-muted">
                @if ($favicon)
                    <img src="{{ $favicon }}" alt="" width="16" height="16" loading="lazy" referrerpolicy="no-referrer" class="size-4 shrink-0 rounded-[3px]" />
                @endif
                @if ($site)
                    <span class="truncate font-medium text-fg-body">{{ $site }}</span>
                    <span aria-hidden="true">·</span>
                @endif
                <span id="{{ $id }}-domain" class="truncate">{{ $domain }}</span>
            </span>
            <span id="{{ $id }}-title" class="line-clamp-2 text-body font-semibold text-fg">{{ $title ?? $domain }}</span>
            @if ($description)
                <span id="{{ $id }}-desc" class="line-clamp-2 text-body text-fg-muted">{{ $description }}</span>
            @endif
            @if ($meta !== '')
                <span class="mt-0.5 text-meta text-fg-muted">{{ $meta }}</span>
            @endif
        </span>
        @if ($image && $variant === 'row')
            <span class="{{ $frame }}" aria-hidden="true">
                <x-ds::icon name="photo" size="6" />
                <img src="{{ $image }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="absolute inset-0 size-full object-cover" />
            </span>
        @endif
    @endif
    @if ($newTab)
        <span id="{{ $id }}-tab" class="sr-only">, opens in a new tab</span>
    @endif
@if ($safe)</a>@else</div>@endif
