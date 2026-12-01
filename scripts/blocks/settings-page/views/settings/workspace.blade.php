{{--
    The workspace's settings: one form per section, each posting to its own
    route and validated by its own Form Request into its own error bag, so
    a mistake in one section never empties another. Each form has its own
    save bar. The controller passes $workspace; a save redirects back with
    `status` flashed, which the toast says.
--}}
@php
    $general = $errors->general;
    $timezones = [
        'Europe/London' => 'London (GMT+0)',
        'Europe/Dublin' => 'Dublin (GMT+0)',
        'Europe/Lisbon' => 'Lisbon (GMT+0)',
        'Atlantic/Reykjavik' => 'Reykjavík (GMT+0)',
        'Europe/Oslo' => 'Oslo (GMT+1)',
        'Europe/Paris' => 'Paris (GMT+1)',
        'Europe/Helsinki' => 'Helsinki (GMT+2)',
        'America/Halifax' => 'Halifax (GMT−4)',
        'America/New_York' => 'New York (GMT−5)',
    ];
@endphp

<x-layouts.app title="Workspace settings">
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <x-settings.nav />

        <div class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header title="Workspace" description="The name, address and defaults everyone at {{ $workspace['name'] }} shares." />

            <form id="general" method="POST" action="{{ route('settings.general.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <x-ds::panel title="General" body="plain">
                    <div class="flex max-w-xl flex-col gap-5">
                        <x-ds::input id="name" name="name" label="Workspace name" required :value="old('name', $workspace['name'])" :error="$general->first('name')" />
                        {{-- The input has no prefix of its own, so the address it makes is said in the help. --}}
                        <x-ds::input id="slug" name="slug" label="Address" required :value="old('slug', $workspace['slug'])" :help="'Your workspace is at pebblework.example/'.$workspace['slug'].'. Old links keep working for 30 days after a change.'" :error="$general->first('slug')" />
                        <x-ds::avatar-upload name="logo" label="Logo" help="Square, at least 256 pixels. Shown in emails and on shared pages." shape="square" :src="$workspace['logo']" :alt="$workspace['name']" :outputSize="256" outputType="image/png" :error="$general->first('logo')" />
                        <x-ds::combobox name="timezone" label="Time zone" help="Due dates and the end of each cycle follow it." :options="$timezones" :value="old('timezone', $workspace['timezone'])" :error="$general->first('timezone')" />
                    </div>
                </x-ds::panel>
                <x-ds::save-bar :error="$general->any() ? 'Nothing was saved. Check the fields marked in red.' : null" />
            </form>

            <form id="preferences" method="POST" action="{{ route('settings.preferences.update') }}">
                @csrf
                @method('PUT')
                <x-ds::panel title="Preferences" body="plain">
                    <div class="flex flex-col gap-6">
                        <div class="flex max-w-xl flex-col gap-4">
                            <x-ds::switch name="public_links" label="Public issue links" help="Anyone with an issue’s link can read it. Only members can comment." :checked="$workspace['public_links']" />
                            <x-ds::switch name="members_invite" label="Members can invite people" help="Otherwise only admins and the owner can." :checked="$workspace['members_invite']" />
                            <x-ds::switch name="digest" label="Weekly digest" help="A summary of the week’s issues, emailed on Monday morning." :checked="$workspace['digest']" />
                        </div>

                        <x-ds::radio-cards name="theme" label="Theme for new members" help="Each person can change their own." :columns="3">
                            <x-ds::radio-card value="light" title="Light" description="Dark text on white." :checked="$workspace['theme'] === 'light'" />
                            <x-ds::radio-card value="dark" title="Dark" description="Light text on near-black." :checked="$workspace['theme'] === 'dark'" />
                            <x-ds::radio-card value="system" title="Match the device" description="Follows each person’s system setting." :checked="$workspace['theme'] === 'system'" />
                        </x-ds::radio-cards>

                        <x-ds::segmented-control name="week_start" label="Weeks start on">
                            @foreach (['monday' => 'Monday', 'sunday' => 'Sunday', 'saturday' => 'Saturday'] as $day => $name)
                                <x-ds::segment :value="$day" :checked="$workspace['week_start'] === $day">{{ $name }}</x-ds::segment>
                            @endforeach
                        </x-ds::segmented-control>
                    </div>
                </x-ds::panel>
                <x-ds::save-bar />
            </form>

            <form id="notification-defaults" method="POST" action="{{ route('settings.notification-defaults.update') }}">
                @csrf
                @method('PUT')
                <x-ds::panel title="Notifications" body="plain">
                    <p class="mb-4 max-w-prose text-body text-fg-muted">What new members are told about, and how. Each person can change their own later.</p>
                    <x-settings.notification-matrix :notify="$workspace['notify']" />
                </x-ds::panel>
                <x-ds::save-bar />
            </form>

            {{-- A modal, not a confirm button: this cannot be undone, so it asks for the address to be typed. --}}
            <div x-data="{ deleteOpen: @js($errors->deleteWorkspace->any()), typed: '' }">
                <x-ds::panel title="Danger zone" icon="exclamation-triangle" iconTone="danger" body="plain">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="max-w-prose">
                            <p class="text-body font-medium text-fg">Delete this workspace</p>
                            <p class="text-body text-fg-muted">Every project, issue and comment goes with it, for all 9 members. This cannot be undone.</p>
                        </div>
                        <x-ds::button variant="danger" aria-haspopup="dialog" x-on:click="deleteOpen = true" class="shrink-0">Delete workspace</x-ds::button>
                    </div>
                </x-ds::panel>

                <x-ds::modal open="deleteOpen" title="Delete {{ $workspace['name'] }}?" description="Every project, issue and comment is deleted for everyone, at once. This cannot be undone." size="sm" :dismissible="false">
                    <form id="delete-workspace" method="POST" action="{{ route('workspace.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <x-ds::input id="confirm" name="confirm" label="Type {{ $workspace['slug'] }} to confirm" autocomplete="off" x-model="typed" :error="$errors->deleteWorkspace->first('confirm')" />
                    </form>

                    <x-slot:footer>
                        <x-ds::button variant="ghost" size="sm" x-on:click="deleteOpen = false; typed = ''">Cancel</x-ds::button>
                        <x-ds::button type="submit" form="delete-workspace" variant="danger" size="sm" :disabled="true" x-bind:disabled="typed !== '{{ $workspace['slug'] }}'">Delete workspace</x-ds::button>
                    </x-slot:footer>
                </x-ds::modal>
            </div>
        </div>
    </div>

    {{--
        Always on the page, so a toast put in it is announced; the flashed
        one is put in once Alpine has started, because a toast that arrives
        with the page is not.
    --}}
    <x-ds::toast-region label="Saved changes">
        @if (session('status'))
            <div x-data="{ shown: false }" x-init="setTimeout(() => shown = true, 200)" class="contents">
                <template x-if="shown">
                    <x-ds::toast tone="success" :duration="5000" dismiss="shown = false">{{ session('status') }}</x-ds::toast>
                </template>
            </div>
        @endif
    </x-ds::toast-region>
</x-layouts.app>
