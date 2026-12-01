{{--
    A project's issues as a list to work through: search and filter, sort,
    page, and act on several at once. Every part is a link or a form, so it
    works with no script. The controller passes $project, $issues (a
    paginator, or null while it is not loaded yet), $counts (status =>
    how many, '' for all), $filters (q, status, assignee, updated as
    [from, to], per_page), $sort, $direction, $people and $error.
--}}
@php
    $statuses = ['todo' => 'To do', 'in_progress' => 'In progress', 'in_review' => 'In review', 'done' => 'Done'];
    $tones = ['todo' => 'neutral', 'in_progress' => 'accent', 'in_review' => 'warning', 'done' => 'success'];
    $priorities = ['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];

    $here = route('projects.issues', $project['key']);
    [$from, $to] = $filters['updated'];
    $day = fn (string $date, string $format = 'j M') => \Illuminate\Support\Carbon::parse($date)->format($format);
    $active = count(array_filter([$filters['q'], $filters['status'], $filters['assignee'], $from ?? $to]));
    $loaded = $issues !== null;
    // What the reader checked before a no-script Delete sent the page back to ask.
    $checked = array_map('strval', old('selected', []));
@endphp

<x-layouts.app title="{{ $project['name'] }} issues">
    <div class="flex flex-col gap-5">
        <x-ds::page-header
            title="Issues"
            :description="number_format($counts['']).' issues in '.$project['name']"
            :secondary="[
                ['label' => 'Export CSV', 'href' => route('projects.issues.export', [$project['key'], ...request()->query()]), 'icon' => 'arrow-down-tray'],
                ['label' => 'Import', 'href' => route('projects.issues.import', $project['key']), 'icon' => 'arrow-up-tray'],
            ]"
            :collapseActions="true"
        >
            <x-slot:actions>
                <x-ds::button icon="plus" :href="route('issues.create')">New issue</x-ds::button>
            </x-slot:actions>
        </x-ds::page-header>

        @if ($counts[''] === 0)
            <x-ds::empty-state icon="inbox" title="No issues in {{ $project['name'] }} yet" description="Report the first one, or bring a list over from a spreadsheet.">
                <x-slot:action>
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-ds::button icon="plus" :href="route('issues.create')">New issue</x-ds::button>
                        <x-ds::button variant="secondary" :href="route('projects.issues.import', $project['key'])">Import a CSV</x-ds::button>
                    </div>
                </x-slot:action>
            </x-ds::empty-state>
        @else
            <form id="issue-filters" method="GET" action="{{ $here }}" class="flex flex-col gap-3">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">
                @if ($filters['status'])
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif

                <x-ds::filter-bar label="Filter issues" :active="$active" :resetHref="$here" :collapsible="true">
                    <x-slot:search>
                        <x-ds::input type="search" name="q" aria-label="Search issues" placeholder="Title or key" icon="magnifying-glass" :value="$filters['q']" />
                    </x-slot:search>

                    <x-ds::input as="select" name="assignee" aria-label="Assignee">
                        <option value="">Anyone</option>
                        <option value="none" @selected($filters['assignee'] === 'none')>Unassigned</option>
                        @foreach ($people as $person)
                            <option value="{{ $person }}" @selected($filters['assignee'] === $person)>{{ $person }}</option>
                        @endforeach
                    </x-ds::input>
                    {{-- The date picker always shows its label (no hideLabel), so it sits a label's height lower than the rest of the row. --}}
                    <div class="w-64">
                        <x-ds::date-picker name="updated" label="Updated" :range="true" :presets="true" :value="[$from, $to]" placeholder="Any time" />
                    </div>
                    <x-ds::button type="submit" variant="secondary">Apply</x-ds::button>

                    <x-slot:applied>
                        @if ($filters['q'])
                            <x-ds::filter-chip label="Search" :value="$filters['q']" :removeHref="request()->fullUrlWithoutQuery(['q', 'page'])" />
                        @endif
                        @if ($filters['status'])
                            <x-ds::filter-chip label="Status" :value="$statuses[$filters['status']]" :removeHref="request()->fullUrlWithoutQuery(['status', 'page'])" />
                        @endif
                        @if ($filters['assignee'])
                            <x-ds::filter-chip label="Assignee" :value="$filters['assignee'] === 'none' ? 'Unassigned' : $filters['assignee']" :removeHref="request()->fullUrlWithoutQuery(['assignee', 'page'])" />
                        @endif
                        @if ($from || $to)
                            <x-ds::filter-chip label="Updated" :value="($from ? $day($from) : '…').' – '.($to ? $day($to, 'j M Y') : '…')" :removeHref="request()->fullUrlWithoutQuery(['updated_start', 'updated_end', 'page'])" />
                        @endif
                    </x-slot:applied>
                </x-ds::filter-bar>
            </form>

            {{-- Links, so a status is one press and needs no script; each keeps the other filters. --}}
            <x-ds::chip-group label="Status" :hideLabel="true" size="sm">
                <x-ds::chip :href="request()->fullUrlWithQuery(['status' => null, 'page' => null])" :active="! $filters['status']" :count="$counts['']">All</x-ds::chip>
                @foreach ($statuses as $value => $name)
                    <x-ds::chip :href="request()->fullUrlWithQuery(['status' => $value, 'page' => null])" :active="$filters['status'] === $value" :count="$counts[$value]">{{ $name }}</x-ds::chip>
                @endforeach
            </x-ds::chip-group>

            @if ($error)
                <x-ds::alert tone="danger" title="The issues could not be loaded">
                    <p>{{ $error }} Your filters are kept; try again in a moment.</p>
                    <x-ds::button variant="secondary" size="sm" icon="arrow-path" :href="request()->fullUrl()" class="mt-3">Try again</x-ds::button>
                </x-ds::alert>
            @else
                {{-- One form for the boxes and the bulk actions; each action posts to its own route. --}}
                <form id="issue-bulk" method="POST" action="{{ route('issues.bulk.archive', $project['key']) }}" class="flex flex-col gap-3">
                    @csrf
                    {{-- So "all 248" means all that match these filters, not every issue. --}}
                    @foreach (request()->only(['q', 'status', 'assignee', 'updated_start', 'updated_end']) as $key => $value)
                        <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                    @endforeach

                    @if (session('confirmDelete'))
                        <x-ds::alert tone="danger" title="Delete {{ session('confirmDelete') }} issues?">
                            <p>They go with their comments and history. This cannot be undone.</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <x-ds::button type="submit" variant="danger" size="sm" :formaction="route('issues.bulk.destroy', $project['key'])" name="confirmed" value="1">Delete {{ session('confirmDelete') }} issues</x-ds::button>
                                <x-ds::button variant="ghost" size="sm" :href="request()->fullUrl()">Keep them</x-ds::button>
                            </div>
                        </x-ds::alert>
                    @endif

                    @if ($loaded && $issues->isNotEmpty())
                        <x-ds::selection-bar for="issues" :count="count($checked)" :total="$issues->total()">
                            <x-ds::button type="submit" variant="secondary" size="sm" icon="archive-box">Archive</x-ds::button>
                            {{-- With the script, Delete asks beside the button. Without it, the plain Delete posts unconfirmed and the controller sends the page back to ask. --}}
                            <x-ds::confirm-popover
                                title="Delete the selected issues?"
                                description="They go with their comments and history. This cannot be undone."
                                confirmLabel="Delete"
                                :formaction="route('issues.bulk.destroy', $project['key'])"
                                name="confirmed"
                                value="1"
                                class="[@media(scripting:none)]:hidden"
                            >
                                <x-slot:trigger>
                                    <x-ds::button variant="secondary" tone="danger" size="sm" icon="trash">Delete</x-ds::button>
                                </x-slot:trigger>
                            </x-ds::confirm-popover>
                            <x-ds::button type="submit" :formaction="route('issues.bulk.destroy', $project['key'])" variant="secondary" tone="danger" size="sm" icon="trash" class="[@media(scripting:enabled)]:hidden">Delete</x-ds::button>
                        </x-ds::selection-bar>
                    @endif

                    <x-ds::skeleton-swap :loaded="$loaded">
                        <x-slot:placeholder>
                            <div class="flex flex-col gap-3 rounded-control border border-border bg-surface p-4">
                                @foreach (range(1, 8) as $row)
                                    <x-ds::skeleton variant="block" size="sm" />
                                @endforeach
                            </div>
                        </x-slot:placeholder>

                        @if ($loaded)
                            <x-ds::table
                                id="issues"
                                label="Issues"
                                :selectable="true"
                                :sort="$sort"
                                :direction="$direction"
                                :columns="[
                                    ['label' => 'Issue', 'key' => 'key', 'sortable' => true],
                                    ['label' => 'Status', 'width' => 'w-32'],
                                    ['label' => 'Priority', 'key' => 'priority', 'sortable' => true, 'width' => 'w-28'],
                                    ['label' => 'Assignee', 'width' => 'w-44'],
                                    ['label' => 'Updated', 'key' => 'updated', 'sortable' => true, 'width' => 'w-28'],
                                    ['label' => '', 'width' => 'w-14'],
                                ]"
                            >
                                @forelse ($issues as $issue)
                                    <x-ds::table-row :value="$issue['id']" :selected="in_array((string) $issue['id'], $checked, true)" :selectLabel="'Select '.$issue['key']">
                                        <x-ds::table-cell>
                                            {{-- The first column says which issue it is, so a phone scrolled sideways still has it. --}}
                                            <a href="{{ route('issues.show', $issue['key']) }}" class="group flex min-w-64 flex-col rounded-chip focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                                                <span class="text-meta tabular-nums text-fg-muted">{{ $issue['key'] }}</span>
                                                <span class="font-medium text-fg group-hover:underline">{{ $issue['title'] }}</span>
                                            </a>
                                        </x-ds::table-cell>
                                        <x-ds::table-cell :nowrap="true"><x-ds::badge :tone="$tones[$issue['status']]">{{ $statuses[$issue['status']] }}</x-ds::badge></x-ds::table-cell>
                                        <x-ds::table-cell :nowrap="true">
                                            @if ($issue['priority'] === 'urgent')
                                                <x-ds::badge tone="danger" :dot="true">Urgent</x-ds::badge>
                                            @else
                                                {{ $priorities[$issue['priority']] }}
                                            @endif
                                        </x-ds::table-cell>
                                        <x-ds::table-cell :nowrap="true">
                                            @if ($issue['assignee'])
                                                <span class="flex items-center gap-2">
                                                    <x-ds::avatar :name="$issue['assignee']" size="xs" :decorative="true" />
                                                    {{ $issue['assignee'] }}
                                                </span>
                                            @else
                                                <span class="text-fg-muted">Unassigned</span>
                                            @endif
                                        </x-ds::table-cell>
                                        <x-ds::table-cell :nowrap="true"><time datetime="{{ $issue['updated'] }}">{{ $day($issue['updated']) }}</time></x-ds::table-cell>
                                        <x-ds::table-cell align="right">
                                            <x-ds::dropdown>
                                                <x-slot:trigger>
                                                    <x-ds::button variant="ghost" size="sm" icon="ellipsis-horizontal" :iconOnly="true" :aria-label="'Actions for '.$issue['key']" />
                                                </x-slot:trigger>

                                                <x-ds::dropdown-item icon="arrow-top-right-on-square" :href="route('issues.show', $issue['key'])">Open</x-ds::dropdown-item>
                                                <x-ds::dropdown-item icon="pencil-square" :href="route('issues.edit', $issue['key'])">Edit</x-ds::dropdown-item>
                                                <x-ds::dropdown-item icon="archive-box" as="button" :formaction="route('issues.archive', $issue['key'])">Archive</x-ds::dropdown-item>
                                            </x-ds::dropdown>
                                        </x-ds::table-cell>
                                    </x-ds::table-row>
                                @empty
                                    <tr>
                                        {{-- Six columns and the boxes' column. --}}
                                        <td colspan="7">
                                            <x-ds::empty-state icon="magnifying-glass" title="No issues match" description="Nothing in {{ $project['name'] }} fits every filter at once. Take one away, or start again." :bare="true">
                                                <x-slot:action>
                                                    <x-ds::button variant="secondary" :href="$here">Clear filters</x-ds::button>
                                                </x-slot:action>
                                            </x-ds::empty-state>
                                        </td>
                                    </tr>
                                @endforelse
                            </x-ds::table>
                        @endif
                    </x-ds::skeleton-swap>
                </form>

                @if ($loaded && $issues->total() > 0)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                        <div class="flex items-center gap-2">
                            {{-- Part of the filter form, which it submits on change; with no script, Show does. --}}
                            <x-ds::input as="select" name="per_page" form="issue-filters" aria-label="Issues per page" x-data x-on:change="$el.form.requestSubmit()">
                                @foreach ([10, 25, 50] as $size)
                                    <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }} per page</option>
                                @endforeach
                            </x-ds::input>
                            <x-ds::button type="submit" form="issue-filters" variant="secondary" class="[@media(scripting:enabled)]:hidden">Show</x-ds::button>
                        </div>
                        <div class="w-full sm:w-auto sm:min-w-0 sm:flex-1">
                            {{ $issues->withQueryString()->links('ds::pagination') }}
                        </div>
                    </div>
                @endif
            @endif
        @endif
    </div>
</x-layouts.app>
