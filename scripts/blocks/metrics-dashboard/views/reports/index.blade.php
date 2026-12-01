{{--
    How the workspace's issues moved over a period, against the period
    before it. Each chart is drawn on the server from a PHP array, with its
    own text alternative and a table of its values for a screen reader.
    The controller passes $period (from, to, and previous: the period
    compared with, in words), $compare and $report (null while it is being
    worked out; see the docs page for its shape).
--}}
@php
    $from = \Illuminate\Support\Carbon::parse($period['from']);
    $to = \Illuminate\Support\Carbon::parse($period['to']);
    $span = $from->isSameMonth($to) ? $from->format('j').'–'.$to->format('j F Y') : $from->format('j M').' – '.$to->format('j M Y');
    $ready = $report !== null;
    $number = ['decimals' => 0];
@endphp

<x-layouts.app title="Reports">
    <div class="@container flex flex-col gap-5">
        <x-ds::page-header title="Reports" :description="'How Tidewater Ferries’ issues moved, '.$span.'.'">
            <x-slot:actions>
                <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-64">
                        <x-ds::date-picker name="period" label="Period" :range="true" :presets="true" :months="2" :confirm="true" :value="[$period['from'], $period['to']]" />
                    </div>
                    {{-- Down to the fields' middle line, as the picker carries a label above it. --}}
                    <x-ds::switch name="compare" value="1" label="Compare" :checked="$compare" :submitUnchecked="false" class="pb-2" />
                    <x-ds::button type="submit" variant="secondary">Update</x-ds::button>
                </form>
            </x-slot:actions>
        </x-ds::page-header>

        @if ($ready && $report['partial'])
            <x-ds::alert>{{ $report['partial'] }}</x-ds::alert>
        @endif

        <x-ds::skeleton-swap :loaded="$ready">
            <x-slot:placeholder>
                <x-ds::skeleton variant="block" size="sm" />
            </x-slot:placeholder>
            @if ($ready)
                <x-ds::metric-ticker label="Today so far" size="sm" :items="$report['today']" />
            @endif
        </x-ds::skeleton-swap>

        {{-- Two tiles a row in a narrow column, four from a wide one: container queries, so the sidebar's width counts. --}}
        <div class="grid grid-cols-1 gap-4 @md:grid-cols-2 @4xl:grid-cols-4">
            @if ($ready)
                @foreach ($report['kpis'] as $kpi)
                    @if ($compare)
                        <x-ds::stat-tile :label="$kpi['label']" :value="$kpi['value']" :delta="$kpi['delta']" :rising="$kpi['rising'] ?? 'good'" :caption="$kpi['previous'] ?? 'on '.$period['previous']" :countUp="false" />
                    @else
                        <x-ds::stat-tile :label="$kpi['label']" :value="$kpi['value']" :caption="$span" :countUp="false" />
                    @endif
                @endforeach
            @else
                @foreach (range(1, 4) as $tile)
                    <x-ds::skeleton variant="block" size="lg" />
                @endforeach
            @endif
        </div>

        <x-ds::panel title="Opened and closed each day" body="plain">
            <x-ds::skeleton-swap :loaded="$ready">
                <x-slot:placeholder><x-ds::skeleton variant="block" size="lg" /></x-slot:placeholder>
                @if ($ready)
                    <x-ds::line-chart
                        label="Issues opened and closed each day"
                        :data="$report['daily']"
                        :series="['Opened', 'Closed']"
                        height="lg"
                        curve="smooth"
                        :format="$number"
                        :table="true"
                        empty="Nothing was opened or closed in this period"
                    />
                @endif
            </x-ds::skeleton-swap>
        </x-ds::panel>

        {{--
            relative and overflow-clip only because a chart's visually hidden
            values table cannot shrink to nothing (a table ignores sr-only's
            width), and at the right edge it would scroll the page sideways.
        --}}
        <div class="relative grid gap-4 overflow-clip @3xl:grid-cols-3">
            <x-ds::panel title="Closed by project" body="plain">
                <x-ds::skeleton-swap :loaded="$ready">
                    <x-slot:placeholder><x-ds::skeleton :lines="5" /></x-slot:placeholder>
                    @if ($ready)
                        <x-ds::bar-chart label="Issues closed by project" :data="$report['byProject']" orientation="horizontal" height="sm" tone="accent" :showValues="true" :table="true" empty="No issue was closed" />
                    @endif
                </x-ds::skeleton-swap>
            </x-ds::panel>

            <x-ds::panel title="Open by priority" body="plain">
                <x-ds::skeleton-swap :loaded="$ready">
                    <x-slot:placeholder><x-ds::skeleton variant="circle" size="lg" /></x-slot:placeholder>
                    @if ($ready)
                        <x-ds::donut-chart label="Open issues by priority" :data="$report['byPriority']" size="sm" legend="bottom" totalLabel="Open" :table="true" empty="No open issues" />
                    @endif
                </x-ds::skeleton-swap>
            </x-ds::panel>

            <x-ds::panel title="From report to release" body="plain">
                <x-ds::skeleton-swap :loaded="$ready">
                    <x-slot:placeholder><x-ds::skeleton :lines="5" /></x-slot:placeholder>
                    @if ($ready)
                        <x-ds::funnel-chart label="Issues from report to release" :data="$report['flow']" height="sm" :table="true" empty="No issue was reported" />
                    @endif
                </x-ds::skeleton-swap>
            </x-ds::panel>
        </div>

        <div class="grid gap-4 @4xl:grid-cols-3">
            <section aria-labelledby="projects-heading" class="flex min-w-0 flex-col gap-3 @4xl:col-span-2">
                <h2 id="projects-heading" class="text-section text-fg">Busiest projects</h2>
                <x-ds::skeleton-swap :loaded="$ready">
                    <x-slot:placeholder><x-ds::skeleton :lines="6" /></x-slot:placeholder>
                    @if ($ready)
                        <x-ds::table label="Busiest projects" :columns="['Project', ['label' => 'Open', 'align' => 'right'], ['label' => 'Closed', 'align' => 'right'], ['label' => 'Median to close', 'align' => 'right'], 'Closed each week']">
                            @forelse ($report['projects'] as $project)
                                <x-ds::table-row>
                                    <x-ds::table-cell>
                                        <a href="{{ route('reports.projects.show', $project['key']) }}" class="rounded-chip font-medium text-fg hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $project['name'] }}</a>
                                    </x-ds::table-cell>
                                    <x-ds::table-cell align="right" class="tabular-nums">{{ $project['open'] }}</x-ds::table-cell>
                                    <x-ds::table-cell align="right" class="tabular-nums">{{ $project['closed'] }}</x-ds::table-cell>
                                    <x-ds::table-cell align="right" :nowrap="true">{{ $project['median'] }}</x-ds::table-cell>
                                    <x-ds::table-cell>
                                        <x-ds::sparkline :values="$project['trend']" variant="bar" width="sm" :label="'Closed each week in '.$project['name']" />
                                    </x-ds::table-cell>
                                </x-ds::table-row>
                            @empty
                                <tr>
                                    <td colspan="5"><x-ds::empty-state title="No project had any activity" :bare="true" /></td>
                                </tr>
                            @endforelse
                        </x-ds::table>
                    @endif
                </x-ds::skeleton-swap>
            </section>

            <x-ds::panel title="Latest activity" body="plain">
                <x-ds::skeleton-swap :loaded="$ready">
                    <x-slot:placeholder><x-ds::skeleton :lines="6" /></x-slot:placeholder>
                    @if ($ready)
                        @if ($report['activity'])
                            <x-ds::timeline label="Latest activity" :dense="true">
                                @foreach ($report['activity'] as $event)
                                    <x-ds::timeline-item
                                        :avatar="$event['who']"
                                        :title="$event['who'].' '.$event['what']"
                                        :href="$event['issue'] ? route('issues.show', $event['issue']) : null"
                                        :time="$event['time']"
                                        :datetime="$event['at']"
                                        :tone="$event['tone']"
                                    />
                                @endforeach
                            </x-ds::timeline>
                        @else
                            <x-ds::empty-state title="Nothing happened" description="No issue was opened, moved or closed in this period." :bare="true" />
                        @endif
                    @endif
                </x-ds::skeleton-swap>
            </x-ds::panel>
        </div>

        <x-ds::panel :title="$ready ? $report['goals']['cycle'].' goals' : 'Goals'" body="plain">
            <x-ds::skeleton-swap :loaded="$ready">
                <x-slot:placeholder><x-ds::skeleton :lines="4" /></x-slot:placeholder>
                @if ($ready)
                    @php $goals = $report['goals']; @endphp
                    <div class="grid items-center gap-6 @3xl:grid-cols-3">
                        <div class="flex flex-col gap-4">
                            @foreach ($goals['progress'] as $goal)
                                <x-ds::progress :label="$goal['label']" :value="$goal['value']" :max="$goal['max']" tone="accent" :showValue="true">{{ $goal['value'] }} of {{ $goal['max'] }}</x-ds::progress>
                            @endforeach
                        </div>
                        <x-ds::activity-rings label="This week" :rings="$goals['rings']" size="sm" :table="true" />
                        <x-ds::gauge
                            label="Questions answered within a day"
                            :value="$goals['answered']"
                            :format="['suffix' => '%']"
                            :thresholds="[['at' => 0, 'tone' => 'danger', 'label' => 'well short'], ['at' => 80, 'tone' => 'warning', 'label' => 'short'], ['at' => 90, 'tone' => 'success', 'label' => 'on target']]"
                        />
                    </div>
                @endif
            </x-ds::skeleton-swap>
        </x-ds::panel>
    </div>
</x-layouts.app>
