{{--
    Every notification, twenty to a page, with All and Unread as links so
    the filter is in the URL. The controller passes $notifications (a
    paginator), $filter (all or unread) and $unread (the count).
--}}
<x-layouts.app title="Notifications">
    <div class="flex flex-col gap-6">
        <x-ds::page-header title="Notifications" description="Mentions, reviews and invitations from Tidewater Ferries.">
            <x-slot:actions>
                @if ($unread)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <x-ds::button type="submit" variant="secondary" icon="check">Mark all as read</x-ds::button>
                    </form>
                @endif
                <x-ds::button variant="secondary" icon="cog-6-tooth" :href="route('settings.notifications')">Settings</x-ds::button>
            </x-slot:actions>

            <x-slot:tabs>
                <x-ds::tabs label="Which notifications" :navigation="true">
                    <x-ds::tab :href="route('notifications.index')" :active="$filter === 'all'">All</x-ds::tab>
                    <x-ds::tab :href="route('notifications.index', ['filter' => 'unread'])" :active="$filter === 'unread'" :count="$unread">Unread</x-ds::tab>
                </x-ds::tabs>
            </x-slot:tabs>
        </x-ds::page-header>

        <x-ds::panel>
            <x-ds::notification-list
                id="notifications-page"
                :title="$filter === 'unread' ? 'Unread' : 'All notifications'"
                :emptyTitle="$filter === 'unread' ? 'Nothing unread' : 'No notifications yet'"
                :emptyDescription="$filter === 'unread' ? 'You have read everything. New mentions and reviews will show up here.' : 'Mentions, reviews and invitations will show up here.'"
            >
                <x-notification-rows :notifications="$notifications->items()" />
            </x-ds::notification-list>
        </x-ds::panel>

        {{ $notifications->withQueryString()->links('ds::pagination') }}
    </div>
</x-layouts.app>
