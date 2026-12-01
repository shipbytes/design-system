{{--
    (a) A list page: title, description, the one primary action, and the
    secondary ones as data so they fold into a More menu when the header is
    narrow. The controller passes $issues.
--}}
@php
    $secondary = [
        ['label' => 'Export CSV', 'href' => route('issues.export'), 'icon' => 'arrow-down-tray'],
        ['label' => 'Import', 'href' => route('issues.import'), 'icon' => 'arrow-up-tray'],
        ['label' => 'Saved views', 'href' => route('views.index'), 'icon' => 'bookmark'],
    ];
@endphp

<x-layouts.app title="My issues">
    <div class="flex flex-col gap-6">
        <x-ds::page-header
            title="My issues"
            description="Assigned to you in every project, the most urgent first."
            :secondary="$secondary"
            :collapseActions="true"
        >
            <x-slot:actions>
                <x-ds::button icon="plus" :href="route('issues.create')">New issue</x-ds::button>
            </x-slot:actions>
        </x-ds::page-header>

        <x-ds::panel>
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
