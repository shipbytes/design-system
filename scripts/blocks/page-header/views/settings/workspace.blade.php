{{--
    (c) A settings page: a title and a line on what the page changes, and
    nothing else in the header; the form holds the actions. The controller
    passes $workspace.
--}}
<x-layouts.app title="Workspace settings">
    <div class="flex flex-col gap-6">
        <x-ds::page-header
            title="Workspace settings"
            description="The name, address and time zone everyone in your workspace sees."
        />

        <x-ds::panel body="plain">
            <form method="POST" action="{{ route('settings.workspace.update') }}" class="flex max-w-xl flex-col gap-5">
                @csrf
                @method('PUT')
                <x-ds::input id="name" name="name" label="Workspace name" required :value="old('name', $workspace['name'])" :error="$errors->first('name')" />
                <x-ds::input id="slug" name="slug" label="Address" :help="'pebblework.example/'.$workspace['slug']" required :value="old('slug', $workspace['slug'])" :error="$errors->first('slug')" />
                <x-ds::input as="select" id="timezone" name="timezone" label="Time zone" help="Due dates and cycle ends follow it." :error="$errors->first('timezone')">
                    @foreach (['Europe/London' => 'London (GMT)', 'Europe/Lisbon' => 'Lisbon (WET)', 'Atlantic/Reykjavik' => 'Reykjavík (GMT)', 'Europe/Oslo' => 'Oslo (CET)'] as $zone => $name)
                        <option value="{{ $zone }}" @selected(old('timezone', $workspace['timezone']) === $zone)>{{ $name }}</option>
                    @endforeach
                </x-ds::input>
                <div>
                    <x-ds::button type="submit">Save changes</x-ds::button>
                </div>
            </form>
        </x-ds::panel>
    </div>
</x-layouts.app>
