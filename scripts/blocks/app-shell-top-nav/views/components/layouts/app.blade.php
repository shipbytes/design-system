{{--
    The other frame: everything in one bar across the top, folding into a
    drawer on a phone, and an optional second row (subnav) for a section's
    own pages. Same name and same view composer as the sidebar shell, so a
    page does not change when the app swaps one for the other.
--}}
@props(['title'])

<x-layouts.base :title="$title">
    <x-ds::top-nav label="Primary" :sticky="true" skipTo="main" container="wide">
        <x-slot:brand>
            <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-control text-body font-semibold text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                <x-ds::icon name="cube" variant="solid" size="5" class="text-accent" />
                Pebblework
            </a>
        </x-slot:brand>

        <x-ds::top-nav-item :href="route('home')" label="Home" :active="request()->routeIs('home')" />
        <x-ds::top-nav-item :href="route('inbox')" label="Inbox" :badge="$inboxCount ?: null" :active="request()->routeIs('inbox')" />
        <x-ds::top-nav-item :href="route('issues.mine')" label="My issues" :active="request()->routeIs('issues.mine')" />
        <x-ds::top-nav-item label="Projects">
            @foreach ($projects as $project)
                <x-ds::top-nav-item
                    :href="route('projects.show', $project['key'])"
                    :label="$project['name']"
                    :active="request()->is('projects/'.$project['key'], 'projects/'.$project['key'].'/*')"
                />
            @endforeach
            <x-ds::top-nav-item :href="route('projects.index')" label="All projects" :active="request()->routeIs('projects.index')" />
        </x-ds::top-nav-item>
        <x-ds::top-nav-item :href="route('reports.index')" label="Reports" :active="request()->routeIs('reports.*')" />

        <x-slot:actions>
            <x-ds::button
                variant="ghost"
                icon="magnifying-glass"
                :iconOnly="true"
                :href="route('search')"
                aria-label="Search"
                aria-keyshortcuts="Control+K Meta+K"
                x-data
                x-on:click.prevent="$dispatch('open-command-palette', { name: 'app' })"
            />
            <x-notification-bell :notifications="$latestNotifications" :unread="$unreadCount" />
            <x-ds::theme-switcher variant="button" />
            <x-ds::user-menu :name="$user->name" :email="$user->email" :compact="true" :signOutAction="route('logout')">
                <div role="group" aria-label="Account">
                    <x-ds::dropdown-item :href="route('settings.profile')" icon="user-circle">Profile</x-ds::dropdown-item>
                    <x-ds::dropdown-item :href="route('settings.workspace')" icon="cog-6-tooth">Workspace settings</x-ds::dropdown-item>
                </div>
                <div role="group" aria-label="Help">
                    <x-ds::dropdown-item :href="route('help')" icon="lifebuoy">Help and shortcuts</x-ds::dropdown-item>
                </div>
            </x-ds::user-menu>
        </x-slot:actions>
    </x-ds::top-nav>

    @isset($subnav)
        {{-- The tabs draw their own rule. --}}
        <div class="bg-surface">
            <div class="mx-auto max-w-7xl px-4">{{ $subnav }}</div>
        </div>
    @endisset

    {{-- A sticky page header stops under the bar: --ds-sticky-offset is its height and its rule. --}}
    <main id="main" tabindex="-1" class="mx-auto w-full max-w-7xl px-4 py-6 focus:outline-hidden lg:py-8 [--ds-sticky-offset:calc(3.5rem+1px)]">
        {{ $slot }}
    </main>

    <x-command-menu :recent="$recentIssues" />

    {{-- On every page, so a toast put in it is announced; the one flashed to this page load is put in a moment after Alpine starts. --}}
    <x-ds::toast-region label="Messages" :flash="session('status')" />
</x-layouts.base>
