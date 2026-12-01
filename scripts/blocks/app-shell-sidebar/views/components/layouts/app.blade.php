{{--
    The app's frame: a sidebar on a desktop, a drawer on a phone, a slim
    row over the page with search, notifications and the theme. Every page
    of the app is wrapped in this layout (x-layouts.app, with a title), and
    a view composer (see the docs page) hands it $user, $teams, $projects,
    $inboxCount, $unreadCount, $latestNotifications and $recentIssues.
--}}
@props(['title'])

<x-layouts.base :title="$title">
    <div class="lg:flex">
        <a href="#main" class="sr-only rounded-control bg-surface px-3 py-2 text-body font-medium text-fg shadow-float focus:not-sr-only focus:fixed focus:start-4 focus:top-3 focus:z-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">Skip to content</a>

        {{-- The rail, the phone's drawer and the collapse toggle; the cookie keeps the width. --}}
        <x-ds::sidebar id="sidebar" :collapsible="true" cookie="sidebar">
            <x-slot:header>
                <x-ds::team-switcher
                    id="team"
                    :teams="$teams"
                    :current="$user->current_team_id"
                    name="team_id"
                    :action="route('current-team.update')"
                    method="PUT"
                    label="Switch workspace"
                >
                    <x-slot:footer>
                        <x-ds::button variant="ghost" size="sm" icon="plus" :href="route('teams.create')">New workspace</x-ds::button>
                    </x-slot:footer>
                </x-ds::team-switcher>
            </x-slot:header>

            <x-ds::nav-item :href="route('home')" label="Home" :active="request()->routeIs('home')">
                <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
            </x-ds::nav-item>
            <x-ds::nav-item :href="route('inbox')" label="Inbox" :badge="$inboxCount ?: null" :active="request()->routeIs('inbox')">
                <x-slot:icon><x-ds::icon name="inbox" /></x-slot:icon>
            </x-ds::nav-item>
            <x-ds::nav-item :href="route('issues.mine')" label="My issues" :active="request()->routeIs('issues.mine')">
                <x-slot:icon><x-ds::icon name="check-circle" /></x-slot:icon>
            </x-ds::nav-item>

            <x-ds::sub-nav id="projects" label="Projects" :href="route('projects.index')">
                <x-slot:icon><x-ds::icon name="folder" /></x-slot:icon>
                @foreach ($projects as $project)
                    <x-ds::nav-item
                        :href="route('projects.show', $project['key'])"
                        :label="$project['name']"
                        :active="request()->is('projects/'.$project['key'], 'projects/'.$project['key'].'/*')"
                    />
                @endforeach
            </x-ds::sub-nav>

            <x-ds::nav-item :href="route('cycles.index')" label="Cycles" :active="request()->routeIs('cycles.*')">
                <x-slot:icon><x-ds::icon name="arrow-path" /></x-slot:icon>
            </x-ds::nav-item>
            <x-ds::nav-item :href="route('reports.index')" label="Reports" :active="request()->routeIs('reports.*')">
                <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
            </x-ds::nav-item>

            <x-ds::nav-item :href="route('settings.workspace')" label="Settings" :active="request()->routeIs('settings.*')" class="mt-auto">
                <x-slot:icon><x-ds::icon name="cog-6-tooth" /></x-slot:icon>
            </x-ds::nav-item>

            <x-slot:footer>
                <x-ds::user-menu id="account" :name="$user->name" :email="$user->email" align="start" :signOutAction="route('logout')">
                    <div role="group" aria-label="Account">
                        <x-ds::dropdown-item :href="route('settings.profile')" icon="user-circle">Profile</x-ds::dropdown-item>
                        <x-ds::dropdown-item :href="route('settings.notifications')" icon="bell">Notification settings</x-ds::dropdown-item>
                    </div>
                    <div role="group" aria-label="Help">
                        <x-ds::dropdown-item :href="route('help')" icon="lifebuoy">Help and shortcuts</x-ds::dropdown-item>
                    </div>
                </x-ds::user-menu>
            </x-slot:footer>
        </x-ds::sidebar>

        {{-- A sticky page header stops under the top row: --ds-sticky-offset is its height. --}}
        <div class="flex min-w-0 flex-1 flex-col [--ds-sticky-offset:3.5rem]">
            <header class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-divider bg-surface-sunken px-4 lg:px-6">
                {{-- Opens the sidebar as a drawer: aria-controls names it. --}}
                <x-ds::button
                    variant="ghost"
                    icon="bars-3"
                    :iconOnly="true"
                    aria-label="Menu"
                    aria-haspopup="dialog"
                    aria-controls="sidebar"
                    aria-expanded="false"
                    class="-ms-2 lg:hidden [@media(scripting:none)]:hidden"
                />

                <div class="min-w-0 flex-1 max-md:hidden">{{ $breadcrumb ?? '' }}</div>
                <div class="flex-1 md:hidden"></div>

                {{-- A link to the search page, which the palette takes over when the script is there. --}}
                <x-ds::button
                    variant="secondary"
                    icon="magnifying-glass"
                    :href="route('search')"
                    aria-keyshortcuts="Control+K Meta+K"
                    x-data
                    x-on:click.prevent="$dispatch('open-command-palette', { name: 'app' })"
                >
                    <span class="max-sm:sr-only">Search</span>
                    <x-ds::kbd shortcut="mod+k" class="ms-4 max-sm:hidden" />
                </x-ds::button>

                <x-notification-bell :notifications="$latestNotifications" :unread="$unreadCount" />
                <x-ds::theme-switcher variant="button" />
            </header>

            <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 focus:outline-hidden lg:px-8 lg:py-8">
                {{ $slot }}
            </main>
        </div>

        <x-command-menu :recent="$recentIssues" />

        {{-- On every page, so a toast put in it is announced; the one flashed to this page load is put in a moment after Alpine starts. --}}
        <x-ds::toast-region label="Messages" :flash="session('status')" />
    </div>
</x-layouts.base>
