{{--
    The sample page: one project, with its own pages in the second row.
    The controller passes $project and $issues.
--}}
<x-layouts.app :title="$project['name']">
    <x-slot:subnav>
        <x-ds::tabs :label="$project['name']" :navigation="true">
            <x-ds::tab :href="route('projects.show', $project['key'])" :active="true" :count="$project['open']">Issues</x-ds::tab>
            <x-ds::tab :href="route('projects.board', $project['key'])">Board</x-ds::tab>
            <x-ds::tab :href="route('projects.cycles', $project['key'])">Cycles</x-ds::tab>
            <x-ds::tab :href="route('projects.settings', $project['key'])">Settings</x-ds::tab>
        </x-ds::tabs>
    </x-slot:subnav>

    <div class="flex flex-col gap-6">
        <x-ds::page-header :title="$project['name']" :description="$project['description']">
            <x-slot:actions>
                <x-ds::button icon="plus" :href="route('issues.create', ['project' => $project['key']])">New issue</x-ds::button>
            </x-slot:actions>
        </x-ds::page-header>

        <x-ds::panel title="Open issues" :action="'All '.$project['open']" :actionHref="route('projects.show', $project['key'])">
            @foreach ($issues as $issue)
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
