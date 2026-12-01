@props([
    /** The heading, and the region's name. */
    'title' => 'Notifications',
    /** How many are unread: a count beside the heading. */
    'unread' => null,
    /** Shown when the slot is empty. */
    'emptyTitle' => 'You are all caught up',
    'emptyDescription' => null,
    /** A link under the list, e.g. to the full page of notifications. The `footer` slot takes markup. */
    'footerHref' => null,
    'footerLabel' => 'View all notifications',
])

@php
    $items = trim((string) $slot);
    $grouped = str_contains($items, 'data-ds-notification-group');
    // Hashed from the heading, not random: Livewire keys a morph by id.
    $id = $attributes->get('id') ?? 'ds-notifications-'.substr(md5((string) $title), 0, 8);
@endphp

<section
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->except('id')->merge(['id' => $id])->class('flex min-w-0 flex-col text-fg-body') }}
>
    <div class="flex items-center gap-2 border-b border-divider px-4 py-3">
        <h2 id="{{ $id }}-title" class="text-section font-semibold text-fg">{{ $title }}</h2>
        @if (filled($unread) && (int) $unread > 0)
            <x-ds::badge tone="accent">{{ $unread }}</x-ds::badge>
        @endif
        @isset($actions)
            <div class="ms-auto flex items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if ($items === '')
        <x-ds::empty-state :bare="true" icon="bell" :title="$emptyTitle" :description="$emptyDescription" />
    @elseif ($grouped)
        <div class="flex flex-col">{{ $slot }}</div>
    @else
        <ul class="divide-y divide-divider">{{ $slot }}</ul>
    @endif

    @if (isset($footer))
        <div class="border-t border-divider px-4 py-2.5">{{ $footer }}</div>
    @elseif ($footerHref)
        <a href="{{ $footerHref }}" class="block border-t border-divider px-4 py-2.5 text-center text-meta font-medium text-accent hover:text-accent-hover hover:underline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring">{{ $footerLabel }}</a>
    @endif
</section>
