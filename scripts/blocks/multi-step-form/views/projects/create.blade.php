{{--
    A new project in four steps, each a normal GET and POST. The controller
    passes $step (details, team, billing, review, or done once created) and
    $draft, the answers so far, kept in the session.
--}}
@php
    $steps = ['details' => 'Details', 'team' => 'Team', 'billing' => 'Billing', 'review' => 'Review'];
    $keys = array_keys($steps);
    $index = array_search($step, $keys, true);
    $position = $index === false ? count($steps) + 1 : $index + 1;
@endphp

<x-layouts.base :title="$step === 'done' ? 'Project created' : 'New project, step '.$position.' of 4: '.$steps[$step]">
    <main class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-10 sm:py-16">
        <x-ds::page-header
            title="New project"
            description="A project holds its issues, its people and its own billing."
            :backHref="route('projects.index')"
            backLabel="Projects"
        />

        <x-ds::panel body="plain">
            <x-ds::stepper label="New project progress">
                @foreach ($steps as $key => $title)
                    @php $n = $loop->iteration; @endphp
                    <x-ds::step
                        :title="$title"
                        :status="$n < $position ? 'complete' : ($n === $position ? 'current' : 'upcoming')"
                        :href="$n < $position && $step !== 'done' ? route('projects.create', $key) : null"
                    />
                @endforeach
            </x-ds::stepper>

            @if ($step === 'done')
                <div class="mt-8 flex flex-col items-start gap-4">
                    <span class="flex size-10 items-center justify-center rounded-control bg-success-tint text-on-success-tint">
                        <x-ds::icon name="check" size="5" />
                    </span>
                    {{-- Focused on arrival, so a screen reader starts at the news. --}}
                    <h2 tabindex="-1" autofocus class="text-title text-fg focus:outline-hidden">{{ $project['name'] }} is ready</h2>
                    <p class="text-body text-fg-muted">
                        We sent {{ trans_choice(':count invitation|:count invitations', $project['invited']) }}.
                        Issues in this project are numbered {{ $project['key'] }}-1, {{ $project['key'] }}-2 and so on.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <x-ds::button :href="route('projects.show', $project['key'])">Open the project</x-ds::button>
                        <x-ds::button variant="secondary" :href="route('projects.create')">Start another</x-ds::button>
                    </div>
                </div>
            @else
                @if ($errors->any())
                    {{-- Focused on arrival when a step comes back with errors. --}}
                    <x-ds::alert tone="danger" :title="$errors->count() === 1 ? 'Check one thing before you go on' : 'Check '.$errors->count().' things before you go on'" class="mt-8" tabindex="-1" autofocus>
                        <ul class="mt-1 list-disc ps-4">
                            @foreach ($errors->messages() as $field => $messages)
                                <li><a href="#{{ $field }}" class="rounded-chip underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $messages[0] }}</a></li>
                            @endforeach
                        </ul>
                    </x-ds::alert>
                @endif

                {{--
                    Focused when the reader arrives from another step (the
                    controller flashes step-moved), so a screen reader says
                    "Step 2 of 4: Team" and Tab goes on into the step. A
                    heading is not a control, so it draws no ring.
                --}}
                <h2
                    id="step-heading"
                    tabindex="-1"
                    @if (session('step-moved') && $errors->isEmpty()) autofocus @endif
                    class="mt-8 text-title text-fg focus:outline-hidden"
                >Step {{ $position }} of 4: {{ $steps[$step] }}</h2>

                <form method="POST" action="{{ route('projects.create.store', $step) }}" class="mt-6" novalidate>
                    @csrf
                    @include('projects.steps.'.$step)

                    <div class="mt-8 flex flex-wrap justify-between gap-3 border-t border-divider pt-5">
                        @if ($index > 0)
                            <x-ds::button variant="secondary" :href="route('projects.create', $keys[$index - 1])" icon="arrow-left">Back</x-ds::button>
                        @else
                            <x-ds::button variant="ghost" :href="route('projects.index')">Cancel</x-ds::button>
                        @endif
                        <x-ds::button type="submit">{{ $step === 'review' ? 'Create project' : 'Continue' }}</x-ds::button>
                    </div>
                </form>
            @endif
        </x-ds::panel>
    </main>
</x-layouts.base>
