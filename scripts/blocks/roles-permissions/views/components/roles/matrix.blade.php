{{--
    Permissions by role: a real table, one body per area, with a row header
    for every permission and a column header for every role, so a screen
    reader says both; each box is also named in full ("Editors can delete
    projects"). Each area's first row has a box per role that sets the
    whole area, mixed when the area is part granted. The owner's column is
    locked on. Posts permissions[role][] for every role but the owner's.

    The package's table draws its head from `columns`, which cannot hold
    a row header or stick, so the head and bodies are written here; the
    table gives the box, the border and the scroll. Its height is capped
    so the head can stick while the rows scroll under it.
--}}
@props(['roles', 'permissions', 'grants', 'shown'])

@php
    // Server-drawn, so a phone shows one role from the first paint; only
    // where scripts run, since without one nothing could switch it.
    $hide = '[@media(scripting:enabled)]:max-md:hidden';
    $hidden = fn (string $role) => $role === $shown ? '' : $hide;
    $toggle = fn (string $role) => "{ '{$hide}': shown !== '{$role}' }";
@endphp

<p id="owner-locked" class="mb-3 flex items-center gap-1.5 text-meta text-fg-muted">
    <x-ds::icon name="lock-closed" size="4" />
    Owners can do everything, and that cannot be changed.
</p>

<x-ds::table label="Permissions by role" class="max-h-[34rem]">
    <thead>
        <tr>
            <th scope="col" class="sticky start-0 top-0 z-30 bg-surface-subtle px-4 py-3 text-left text-overline uppercase text-fg-muted">Permission</th>
            @foreach ($roles as $key => $role)
                <th scope="col" class="sticky top-0 z-20 w-24 bg-surface-subtle px-4 py-3 text-center text-overline uppercase text-fg-muted {{ $hidden($key) }}" x-bind:class="{{ $toggle($key) }}">{{ $role['name'] }}</th>
            @endforeach
        </tr>
    </thead>

    @foreach ($permissions as $area => $rows)
        {{-- An area's box sets every box under it; any box sets its area's box: on, off or mixed. --}}
        <tbody class="border-t border-divider" x-data x-ds-check-all>
            <tr class="bg-surface-subtle">
                <th scope="rowgroup" class="sticky start-0 z-10 bg-surface-subtle px-4 py-2 text-left text-body font-medium text-fg">{{ $area }}</th>
                @foreach ($roles as $key => $role)
                    @php
                        $on = count(array_intersect(array_keys($rows), $grants[$key] ?? []));
                        $locked = $key === 'owner';
                    @endphp
                    <x-ds::table-cell align="center" :class="$hidden($key)" x-bind:class="{{ $toggle($key) }}">
                        <x-ds::checkbox
                            :label="$role['plural'].' can do everything under '.$area"
                            :hideLabel="true"
                            :checked="$locked || $on === count($rows)"
                            :indeterminate="! $locked && $on > 0 && $on < count($rows)"
                            :disabled="$locked"
                            :aria-describedby="$locked ? 'owner-locked' : null"
                            :data-ds-check-all="$locked ? null : $key"
                            :data-role="$key"
                            class="justify-center"
                        />
                    </x-ds::table-cell>
                @endforeach
            </tr>
            @foreach ($rows as $permission => [$title, $can])
                <x-ds::table-row :hover="false" class="border-t border-divider">
                    <th scope="row" class="sticky start-0 z-10 whitespace-nowrap bg-surface px-4 py-3 ps-8 text-left text-body font-normal text-fg">{{ $title }}</th>
                    @foreach ($roles as $key => $role)
                        @php $locked = $key === 'owner'; @endphp
                        <x-ds::table-cell align="center" :class="$hidden($key)" x-bind:class="{{ $toggle($key) }}">
                            <x-ds::checkbox
                                :name="$locked ? null : 'permissions['.$key.'][]'"
                                :value="$permission"
                                :label="$role['plural'].' can '.$can"
                                :hideLabel="true"
                                :checked="$locked || in_array($permission, $grants[$key] ?? [], true)"
                                :disabled="$locked"
                                :aria-describedby="$locked ? 'owner-locked' : null"
                                data-permission
                                :data-ds-check-item="$locked ? null : $key"
                                :data-role="$key"
                                class="justify-center"
                            />
                        </x-ds::table-cell>
                    @endforeach
                </x-ds::table-row>
            @endforeach
        </tbody>
    @endforeach
</x-ds::table>
