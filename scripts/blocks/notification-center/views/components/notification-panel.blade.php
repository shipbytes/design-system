{{--
    The list the bell opens: the latest notifications, Mark all as read,
    and the way to the full page. Drawn in the popover and in the phone's
    drawer, so it takes an id for each.
--}}
@props(['id', 'notifications' => [], 'unread' => 0])

<x-ds::notification-list
    :id="$id"
    :unread="$unread"
    emptyDescription="Mentions, reviews and invitations will show up here."
    :footerHref="route('notifications.index')"
    {{ $attributes }}
>
    @if ($unread)
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-ds::button type="submit" variant="ghost" size="sm">Mark all as read</x-ds::button>
            </form>
        </x-slot:actions>
    @endif

    <x-notification-rows :notifications="$notifications" />
</x-ds::notification-list>
