{{-- The sample page: what the controller for the home route returns. --}}
<x-layouts.app title="Home">
    <div class="flex flex-col gap-6">
        <x-ds::page-header title="Home" description="What needs you in Tidewater Ferries this week.">
            <x-slot:actions>
                <x-ds::button icon="plus" :href="route('issues.create')">New issue</x-ds::button>
            </x-slot:actions>
        </x-ds::page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ds::stat-tile label="Assigned to you" :value="$stats['assigned']" caption="open issues" :countUp="false" :href="route('issues.mine')" />
            <x-ds::stat-tile label="Due this week" :value="$stats['due']" caption="before Friday" :countUp="false" />
            <x-ds::stat-tile label="Closed this cycle" :value="$stats['closed']" :delta="$stats['closedChange']" caption="on the last cycle" :countUp="false" />
        </div>

        <x-ds::panel title="Assigned to you" action="View all" :actionHref="route('issues.mine')">
            @foreach ($assigned as $issue)
                <x-ds::panel-row :href="route('issues.show', $issue['key'])">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="w-16 shrink-0 text-meta tabular-nums text-fg-muted">{{ $issue['key'] }}</span>
                        <span class="min-w-0 flex-1 truncate text-fg">{{ $issue['title'] }}</span>
                        <x-ds::badge :tone="$issue['tone']">{{ $issue['status'] }}</x-ds::badge>
                    </span>
                </x-ds::panel-row>
            @endforeach
        </x-ds::panel>
    </div>
</x-layouts.app>
