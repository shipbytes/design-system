{{--
    The roles and what each may do. The controller passes $roles (key =>
    name, plural, description, members, custom), $permissions (area =>
    permission => [row header, words]) and $grants (role => permissions).
    The owner's are fixed, so they are drawn locked and never posted.
--}}
@php
    $copyFrom = collect($roles)->except('owner')->map(fn ($role) => $role['name'])->all();
    $create = $errors->createRole;
@endphp

<x-layouts.app title="Roles and permissions">
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <x-settings.nav />

        <div x-data="{ createOpen: @js($create->any()) }" class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header title="Roles and permissions" description="What each role can do. A member has one role.">
                <x-slot:actions>
                    <x-ds::button icon="plus" aria-haspopup="dialog" x-on:click="createOpen = true">Create role</x-ds::button>
                </x-slot:actions>
            </x-ds::page-header>

            <x-ds::panel title="Roles">
                @foreach ($roles as $key => $role)
                    <x-ds::panel-row>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 font-medium text-fg">
                                {{ $role['name'] }}
                                @if ($role['custom'])
                                    <x-ds::badge tone="accent">Custom</x-ds::badge>
                                @endif
                            </p>
                            <p class="text-meta text-fg-muted">{{ $role['description'] }}</p>
                        </div>
                        <p class="shrink-0 text-meta text-fg-muted">{{ $role['members'] }} {{ Str::plural('member', $role['members']) }}</p>
                        @if ($role['custom'])
                            <form method="POST" action="{{ route('roles.destroy', $key) }}">
                                @csrf
                                @method('DELETE')
                                <x-ds::confirm-button question="Delete {{ $role['name'] }}? Its members become Viewers." variant="ghost" size="sm" />
                            </form>
                        @endif
                    </x-ds::panel-row>
                @endforeach
            </x-ds::panel>

            <form
                id="permissions"
                method="POST"
                action="{{ route('permissions.update') }}"
                x-data="{
                    shown: 'editor',
                    {{-- An area's box sets every box under it; any box sets its area's box: on, off or mixed. --}}
                    sync(box) {
                        const area = box.closest('tbody');
                        const all = area.querySelector('[data-group-all][data-role=' + box.dataset.role + ']');
                        if (box === all) area.querySelectorAll('[data-permission][data-role=' + box.dataset.role + ']').forEach((b) => b.checked = all.checked);
                        this.recount(all);
                    },
                    recount(all) {
                        const boxes = [...all.closest('tbody').querySelectorAll('[data-permission][data-role=' + all.dataset.role + ']')];
                        const on = boxes.filter((b) => b.checked).length;
                        all.checked = on === boxes.length;
                        all.indeterminate = on > 0 && on < boxes.length;
                    },
                }"
                {{-- Discard resets the boxes natively, which cannot put an area's mixed mark back. --}}
                x-on:discard="$el.querySelectorAll('[data-group-all]:not(:disabled)').forEach((all) => recount(all))"
            >
                @csrf
                @method('PUT')
                <x-ds::panel title="Permissions" body="plain">
                    {{-- A phone has no room for every role: one at a time, chosen here. Only where a script can switch it. --}}
                    <x-ds::input as="select" label="Show the permissions of" x-model="shown" class="mb-4 md:hidden [@media(scripting:none)]:hidden">
                        @foreach ($roles as $key => $role)
                            <option value="{{ $key }}" @selected($key === 'editor')>{{ $role['plural'] }}</option>
                        @endforeach
                    </x-ds::input>

                    {{-- Each box's change reaches here before the save bar, so it compares the boxes as sync left them. --}}
                    <div x-on:change="$event.target.dataset.role && $event.target.dataset.role !== 'owner' && sync($event.target)">
                        <x-roles.matrix :roles="$roles" :permissions="$permissions" :grants="$grants" shown="editor" />
                    </div>
                </x-ds::panel>
                <x-ds::save-bar message="Permissions not saved yet" />
            </form>

            <x-ds::modal open="createOpen" title="Create a role" description="Name it for what the people in it do." size="md">
                <form id="create-role" method="POST" action="{{ route('roles.store') }}" class="flex flex-col gap-5">
                    @csrf
                    <x-ds::input name="name" label="Name" required :value="old('name')" :error="$create->first('name')" />
                    <x-ds::input as="textarea" name="description" label="Description" help="One line, shown beside the role." :rows="2" :error="$create->first('description')">{{ old('description') }}</x-ds::input>
                    <x-ds::select name="copy_from" label="Start from" help="Copies that role’s permissions; change them after." :options="$copyFrom" :value="old('copy_from')" placeholder="Nothing: every box off" />
                </form>

                <x-slot:footer>
                    <x-ds::button variant="ghost" size="sm" x-on:click="createOpen = false">Cancel</x-ds::button>
                    <x-ds::button type="submit" form="create-role" size="sm">Create role</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>
</x-layouts.app>
