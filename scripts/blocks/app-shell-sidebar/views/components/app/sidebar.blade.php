{{--
    What the rail and the phone's drawer both show: the workspace, the
    pages, the account. Drawn twice, so every id inside starts with
    $prefix. collapsedWhen is the rail's Alpine flag and compact how it is
    drawn at first; the drawer passes neither and is never collapsed.
--}}
@props([
    'prefix',
    'user',
    'teams',
    'projects',
    'inboxCount' => 0,
    'collapsedWhen' => null,
    'compact' => false,
])

@php
    // The team switcher and the user menu are compact or not on the server
    // alone, so a rail that collapses as you watch draws each both ways and
    // shows the one that fits, each with its own ids. The drawer draws one.
    $sizes = $collapsedWhen ? [false, true] : [false];
@endphp

<div class="flex h-full flex-col gap-4 p-3">
    @foreach ($sizes as $small)
        <div
            @if ($collapsedWhen)
                x-show="{{ $small ? '' : '! ' }}({{ $collapsedWhen }})"
                @if ($small !== $compact) style="display: none" @endif
            @endif
        >
            <x-ds::team-switcher
                :id="$prefix.'-team'.($small ? '-compact' : '')"
                :teams="$teams"
                :current="$user->current_team_id"
                name="team_id"
                :action="route('current-team.update')"
                method="PUT"
                label="Switch workspace"
                :compact="$small"
            >
                <x-slot:footer>
                    <x-ds::button variant="ghost" size="sm" icon="plus" :href="route('teams.create')">New workspace</x-ds::button>
                </x-slot:footer>
            </x-ds::team-switcher>
        </div>
    @endforeach

    <nav aria-label="Primary" class="-mx-1 flex min-h-0 flex-1 flex-col gap-0.5 overflow-y-auto px-1">
        <x-ds::nav-item :href="route('home')" label="Home" :active="request()->routeIs('home')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
        </x-ds::nav-item>
        <x-ds::nav-item :href="route('inbox')" label="Inbox" :badge="$inboxCount ?: null" :active="request()->routeIs('inbox')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="inbox" /></x-slot:icon>
        </x-ds::nav-item>
        <x-ds::nav-item :href="route('issues.mine')" label="My issues" :active="request()->routeIs('issues.mine')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="check-circle" /></x-slot:icon>
        </x-ds::nav-item>

        <x-ds::sub-nav :id="$prefix.'-projects'" label="Projects" :href="route('projects.index')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="folder" /></x-slot:icon>
            @foreach ($projects as $project)
                <x-ds::nav-item
                    :href="route('projects.show', $project['key'])"
                    :label="$project['name']"
                    :active="request()->is('projects/'.$project['key'], 'projects/'.$project['key'].'/*')"
                />
            @endforeach
        </x-ds::sub-nav>

        <x-ds::nav-item :href="route('cycles.index')" label="Cycles" :active="request()->routeIs('cycles.*')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="arrow-path" /></x-slot:icon>
        </x-ds::nav-item>
        <x-ds::nav-item :href="route('reports.index')" label="Reports" :active="request()->routeIs('reports.*')" :collapsedWhen="$collapsedWhen">
            <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
        </x-ds::nav-item>

        <x-ds::nav-item :href="route('settings.workspace')" label="Settings" :active="request()->routeIs('settings.*')" :collapsedWhen="$collapsedWhen" class="mt-auto">
            <x-slot:icon><x-ds::icon name="cog-6-tooth" /></x-slot:icon>
        </x-ds::nav-item>
    </nav>

    @foreach ($sizes as $small)
        <div
            @if ($collapsedWhen)
                x-show="{{ $small ? '' : '! ' }}({{ $collapsedWhen }})"
                @if ($small !== $compact) style="display: none" @endif
            @endif
        >
            <x-ds::user-menu
                :id="$prefix.'-account'.($small ? '-compact' : '')"
                :name="$user->name"
                :email="$user->email"
                :compact="$small"
                align="start"
                :signOutAction="route('logout')"
            >
                <div role="group" aria-label="Account">
                    <x-ds::dropdown-item :href="route('settings.profile')" icon="user-circle">Profile</x-ds::dropdown-item>
                    <x-ds::dropdown-item :href="route('settings.notifications')" icon="bell">Notification settings</x-ds::dropdown-item>
                </div>
                <div role="group" aria-label="Help">
                    <x-ds::dropdown-item :href="route('help')" icon="lifebuoy">Help and shortcuts</x-ds::dropdown-item>
                </div>
            </x-ds::user-menu>
        </div>
    @endforeach
</div>
