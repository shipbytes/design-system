{{--
    Every form control the package has, as one long form: each control as it
    starts and with an error, and in each section one required and one
    disabled. A sheet to check a theme or an upgrade against, and to copy a
    field from. Each section is its own view, included below.
--}}
@php
    $sections = [
        'text' => 'Text',
        'choices' => 'Choices',
        'lists' => 'Lists',
        'numbers' => 'Numbers',
        'contact' => 'Phone, codes and keys',
        'dates' => 'Dates and times',
        'files' => 'Files, pictures and colour',
        'more' => 'Shortcuts, editing and order',
    ];
@endphp

<x-layouts.base title="Every input type">
    <x-ds::top-nav skipTo="main" container="wide">
        <x-slot:brand>
            <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-control text-section text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                <span class="flex size-7 items-center justify-center rounded-control bg-surface-inverse text-on-inverse">
                    <x-ds::icon name="cube-transparent" size="4" />
                </span>
                Pebblework
            </a>
        </x-slot:brand>
        <x-ds::top-nav-item :href="route('projects.index')" label="Projects" />
        <x-ds::top-nav-item :href="route('settings')" label="Settings" :active="true" />
    </x-ds::top-nav>

    <main id="main" class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:flex-row lg:gap-10 lg:py-12">
        <aside class="lg:w-56 lg:shrink-0">
            <nav aria-label="Sections" class="flex flex-col gap-0.5 lg:sticky lg:top-6">
                @foreach ($sections as $id => $title)
                    <x-ds::nav-item :href="'#'.$id" :label="$title" />
                @endforeach
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header
                title="Every input type"
                description="Each control as it starts and with an error. Change anything and the save bar appears."
            />

            <form id="every-input" method="POST" action="{{ route('examples.every-input') }}" enctype="multipart/form-data" class="flex flex-col gap-6" novalidate>
                @csrf

                @foreach ($sections as $id => $title)
                    {{-- scroll-mt: a section reached from the nav keeps a little room above it. --}}
                    <section id="{{ $id }}" aria-labelledby="{{ $id }}-heading" class="scroll-mt-6">
                        <x-ds::panel body="plain">
                            <h2 id="{{ $id }}-heading" class="mb-6 text-title text-fg">{{ $title }}</h2>
                            <div class="grid gap-x-8 gap-y-7 md:grid-cols-2">
                                @include('examples.every-input.'.$id)
                            </div>
                        </x-ds::panel>
                    </section>
                @endforeach

                <x-ds::save-bar form="every-input" />
            </form>
        </div>
    </main>
</x-layouts.base>
