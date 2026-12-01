{{--
    The app's frame: a sidebar on a desktop, a drawer on a phone, a slim
    row over the page with search, notifications and the theme. Every page
    of the app is wrapped in this layout (x-layouts.app, with a title), and
    a view composer (see the docs page) hands it $user, $teams, $projects,
    $inboxCount, $unreadCount, $latestNotifications and $recentIssues.
--}}
@props(['title'])

@php
    // Written by the toggle below and read here, so the rail is drawn at
    // the reader's width on the first paint, not corrected after it.
    $collapsed = request()->cookie('sidebar') === 'collapsed';
@endphp

<x-layouts.base :title="$title">
    <div
        x-data="{
            navOpen: false,
            collapsed: @js($collapsed),
            toggleRail() {
                this.collapsed = ! this.collapsed;
                document.cookie = 'sidebar=' + (this.collapsed ? 'collapsed' : 'expanded') + '; path=/; max-age=31536000; samesite=lax';
            },
        }"
        x-init="matchMedia('(min-width: 64rem)').addEventListener('change', (e) => e.matches && (navOpen = false))"
        class="lg:flex"
    >
        <a href="#main" class="sr-only rounded-control bg-surface px-3 py-2 text-body font-medium text-fg shadow-float focus:not-sr-only focus:fixed focus:start-4 focus:top-3 focus:z-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">Skip to content</a>

        {{--
            The rail. Below lg it gives way to the drawer, but only where a
            script can open one: with scripting off it stays, above the page.
        --}}
        <div
            @class([
                'border-b border-divider bg-surface max-lg:[@media(scripting:enabled)]:hidden lg:sticky lg:top-0 lg:h-dvh lg:shrink-0 lg:border-e lg:border-b-0',
                'lg:w-14' => $collapsed,
                'lg:w-60' => ! $collapsed,
            ])
            :class="{ 'lg:w-14': collapsed, 'lg:w-60': ! collapsed }"
        >
            <x-app.sidebar
                prefix="rail"
                :user="$user"
                :teams="$teams"
                :projects="$projects"
                :inboxCount="$inboxCount"
                collapsedWhen="collapsed"
                :compact="$collapsed"
            />
        </div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-divider bg-surface-sunken px-4 lg:px-6">
                <x-ds::button
                    variant="ghost"
                    icon="bars-3"
                    :iconOnly="true"
                    aria-label="Menu"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    x-on:click="navOpen = true"
                    x-bind:aria-expanded="navOpen"
                    class="-ms-2 lg:hidden [@media(scripting:none)]:hidden"
                />
                <x-ds::button
                    variant="ghost"
                    :iconOnly="true"
                    aria-label="Collapse sidebar"
                    :aria-pressed="$collapsed ? 'true' : 'false'"
                    x-on:click="toggleRail()"
                    x-bind:aria-pressed="collapsed"
                    class="-ms-2 max-lg:hidden [@media(scripting:none)]:hidden"
                >
                    <x-ds::icon-swap from="chevron-double-left" to="chevron-double-right" />
                </x-ds::button>

                <div class="min-w-0 flex-1 max-md:hidden">{{ $breadcrumb ?? '' }}</div>
                <div class="flex-1 md:hidden"></div>

                {{-- A link to the search page, which the palette takes over when the script is there. --}}
                <x-ds::button
                    variant="secondary"
                    icon="magnifying-glass"
                    :href="route('search')"
                    aria-keyshortcuts="Control+K Meta+K"
                    x-data
                    x-on:click.prevent="$dispatch('open-command-palette', { name: 'app' })"
                >
                    <span class="max-sm:sr-only">Search</span>
                    <x-ds::kbd shortcut="mod+k" class="ms-4 max-sm:hidden" />
                </x-ds::button>

                <x-notification-bell :notifications="$latestNotifications" :unread="$unreadCount" />
                <x-ds::theme-switcher variant="button" />
            </header>

            <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 focus:outline-hidden lg:px-8 lg:py-8">
                {{ $slot }}
            </main>
        </div>

        {{-- The phone's sidebar: the same one, drawn only while open, with its own ids. --}}
        <x-ds::drawer open="navOpen" title="Menu" side="left" size="sm">
            <template x-if="navOpen">
                <div class="-mx-5 -my-4" x-on:click="if ($event.target.closest('a[href]')) navOpen = false">
                    <x-app.sidebar
                        prefix="drawer"
                        :user="$user"
                        :teams="$teams"
                        :projects="$projects"
                        :inboxCount="$inboxCount"
                    />
                </div>
            </template>
        </x-ds::drawer>

        <x-command-menu :recent="$recentIssues" />
    </div>
</x-layouts.base>
