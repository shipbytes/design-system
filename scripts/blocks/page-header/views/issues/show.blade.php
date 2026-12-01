{{--
    (b) A detail page: the way back, the issue's place in the app (in the
    shell's top row), its title with its status and the people on it, its
    actions, and its sections as tabs on the header's bottom edge. The
    controller passes $issue.
--}}
@php
    $secondary = [
        ['label' => 'Edit', 'href' => route('issues.edit', $issue['key']), 'icon' => 'pencil-square'],
        ['label' => 'Move to project', 'href' => route('issues.move', $issue['key']), 'icon' => 'arrow-right-circle'],
        ['label' => 'Delete', 'href' => route('issues.delete', $issue['key']), 'icon' => 'trash', 'tone' => 'danger'],
    ];
@endphp

<x-layouts.app :title="$issue['key'].': '.$issue['title']">
    <x-slot:breadcrumb>
        <x-ds::breadcrumb>
            <x-ds::breadcrumb-item :href="route('projects.index')">Projects</x-ds::breadcrumb-item>
            <x-ds::breadcrumb-item :href="route('projects.show', $issue['project']['key'])">{{ $issue['project']['name'] }}</x-ds::breadcrumb-item>
            <x-ds::breadcrumb-item :current="true">{{ $issue['key'] }}</x-ds::breadcrumb-item>
        </x-ds::breadcrumb>
    </x-slot:breadcrumb>

    <div class="flex flex-col gap-6">
        <x-ds::page-header
            :title="$issue['title']"
            :backHref="route('projects.show', $issue['project']['key'])"
            :backLabel="$issue['project']['name']"
            :secondary="$secondary"
            :collapseActions="true"
        >
            <x-slot:meta>
                <x-ds::badge :tone="$issue['tone']" :dot="true">{{ $issue['status'] }}</x-ds::badge>
                <x-ds::avatar-group label="Assignees" :avatars="$issue['assignees']" size="xs" />
            </x-slot:meta>
            <x-slot:description>
                {{ $issue['key'] }} · opened by {{ $issue['author'] }} on {{ $issue['opened'] }}
            </x-slot:description>
            <x-slot:actions>
                <form method="POST" action="{{ route('issues.close', $issue['key']) }}">
                    @csrf
                    <x-ds::button type="submit" icon="check-circle">Close issue</x-ds::button>
                </form>
            </x-slot:actions>
            <x-slot:tabs>
                <x-ds::tabs label="Issue sections" :navigation="true">
                    <x-ds::tab :href="route('issues.show', $issue['key'])" :active="true">Details</x-ds::tab>
                    <x-ds::tab :href="route('issues.activity', $issue['key'])" :count="$issue['comments']">Activity</x-ds::tab>
                    <x-ds::tab :href="route('issues.links', $issue['key'])" :count="$issue['links']">Linked issues</x-ds::tab>
                </x-ds::tabs>
            </x-slot:tabs>
        </x-ds::page-header>

        <x-ds::panel title="Description" body="plain">
            <div class="flex max-w-prose flex-col gap-3 text-body text-fg-body">
                @foreach ($issue['description'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </x-ds::panel>
    </div>
</x-layouts.app>
