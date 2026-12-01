{{--
    The app-wide launcher, once, in the layout. Pages and actions come from
    config/commands.php; $recent is the reader's last few issues, from the
    layout's view composer: an empty list for none, null while they are
    still being fetched, which draws the palette busy. Opened by Ctrl+K or
    Cmd+K, and by any button that dispatches open-command-palette with the
    name "app".
--}}
@props(['recent' => null])

<x-ds::command-palette
    name="app"
    label="Search Pebblework"
    placeholder="Search pages, actions and recent issues…"
    emptyText="Nothing matches. Try a page, an action, or an issue key such as HBR-142."
    :loading="$recent === null"
    x-on:copy-page-link="navigator.clipboard?.writeText(location.href)"
>
    @if (! empty($recent))
        <x-ds::command-group label="Recent">
            @foreach ($recent as $issue)
                <x-ds::command-item
                    :label="$issue['key'].' '.$issue['title']"
                    :href="route('issues.show', $issue['key'])"
                    icon="clock"
                    :keywords="$issue['project']"
                >{{ $issue['project'] }}</x-ds::command-item>
            @endforeach
        </x-ds::command-group>
    @endif

    <x-ds::command-group label="Navigation">
        @foreach (config('commands.pages', []) as $command)
            <x-ds::command-item
                :label="$command['label']"
                :href="isset($command['route']) ? route($command['route']) : null"
                :action="$command['event'] ?? null"
                :icon="$command['icon'] ?? null"
                :shortcut="$command['shortcut'] ?? null"
                :keywords="$command['keywords'] ?? null"
            />
        @endforeach
    </x-ds::command-group>

    <x-ds::command-group label="Actions">
        @foreach (config('commands.actions', []) as $command)
            <x-ds::command-item
                :label="$command['label']"
                :href="isset($command['route']) ? route($command['route']) : null"
                :action="$command['event'] ?? null"
                :icon="$command['icon'] ?? null"
                :shortcut="$command['shortcut'] ?? null"
                :keywords="$command['keywords'] ?? null"
            />
        @endforeach
    </x-ds::command-group>

    <x-slot:footer>
        <span class="flex items-center gap-1.5"><x-ds::kbd :keys="['↑', '↓']" separator="" /> to move</span>
        <span class="flex items-center gap-1.5"><x-ds::kbd>Enter</x-ds::kbd> to open</span>
        <span class="ms-auto flex items-center gap-1.5"><x-ds::kbd>Esc</x-ds::kbd> to close</span>
    </x-slot:footer>
</x-ds::command-palette>
