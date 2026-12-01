{{--
    The settings pages, beside the page on a desktop and as a row of tabs
    above it on a phone. Both are links, so the current page is marked
    from the route and the nav works with no script. Only one of the two
    is shown at a time, so a screen reader meets one nav.
--}}
@php
    $pages = [
        'settings.workspace' => 'Workspace',
        'settings.members' => 'Members',
        'settings.roles' => 'Roles and permissions',
        'settings.api-keys' => 'API keys',
        'settings.billing' => 'Billing',
    ];
@endphp

<div class="lg:w-48 lg:shrink-0">
    <nav aria-label="Settings" class="flex flex-col gap-0.5 max-lg:hidden lg:sticky lg:top-20">
        @foreach ($pages as $route => $label)
            <x-ds::nav-item :href="route($route)" :label="$label" :active="request()->routeIs($route)" />
        @endforeach
    </nav>

    <x-ds::tabs label="Settings" :navigation="true" class="lg:hidden">
        @foreach ($pages as $route => $label)
            <x-ds::tab :href="route($route)" :active="request()->routeIs($route)">{{ $label }}</x-ds::tab>
        @endforeach
    </x-ds::tabs>
</div>
