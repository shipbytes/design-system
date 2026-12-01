{{--
    The bell in the shell's top row: a popover under it on a desktop, a
    drawer on a phone, both holding the same panel, and a link to the
    notifications page with no script. $notifications are the
    latest few and $unread the count, from the layout's view composer; the
    Livewire version on the docs page keeps them fresh.
--}}
@props(['notifications' => [], 'unread' => 0])

@php
    // The badge is drawn only, so the count is in the name too.
    $name = $unread ? "Notifications, {$unread} unread" : 'Notifications';
@endphp

<div x-data="{ notificationsOpen: false }" class="flex">
    {{-- With no script to open either, the bell is a link to the page of them all. --}}
    <x-ds::button
        variant="ghost"
        icon="bell"
        :iconOnly="true"
        :badge="$unread ?: null"
        :href="route('notifications.index')"
        :aria-label="$name"
        class="[@media(scripting:enabled)]:hidden"
    />

    <x-ds::popover labelledby="notifications-popover-title" width="lg" placement="bottom-end" class="max-lg:hidden [@media(scripting:none)]:hidden">
        <x-slot:trigger>
            <x-ds::button variant="ghost" icon="bell" :iconOnly="true" :badge="$unread ?: null" :aria-label="$name" />
        </x-slot:trigger>

        <x-notification-panel id="notifications-popover" :notifications="$notifications" :unread="$unread" class="-m-4" />
    </x-ds::popover>

    {{-- A phone has no room for a popover: the bell opens a drawer, drawn only while open. --}}
    <x-ds::button
        variant="ghost"
        icon="bell"
        :iconOnly="true"
        :badge="$unread ?: null"
        :aria-label="$name"
        aria-haspopup="dialog"
        x-on:click="notificationsOpen = true"
        class="lg:hidden [@media(scripting:none)]:hidden"
    />
    <x-ds::drawer open="notificationsOpen" side="right" size="sm" label="Notifications">
        <template x-if="notificationsOpen">
            {{-- The drawer has no title bar, the list has its own heading: its head row leaves room for the drawer's Close in the corner. --}}
            <x-notification-panel id="notifications-drawer" :notifications="$notifications" :unread="$unread" class="-mx-5 -my-4 [&>div:first-child]:pe-14" />
        </template>
    </x-ds::drawer>
</div>
