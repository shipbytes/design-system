{{--
    Who is in the workspace: invite people, follow up the invitations, and
    change roles or remove members. The controller passes $members (a
    paginator of the filtered members), $invitations, $seats (used and
    limit, pending invitations included) and $filters (q and role).
--}}
@php
    $roles = ['admin' => 'Admin', 'editor' => 'Editor', 'viewer' => 'Viewer'];
    $full = $seats['used'] >= $seats['limit'];
    $invite = $errors->invite;
    $filtered = array_filter($filters);
@endphp

<x-layouts.app title="Members">
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <x-settings.nav />

        <div class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header title="Members" description="Everyone who can sign in to Tidewater Ferries, and what they can do." />

            <x-ds::panel title="Invite people" body="plain">
                <div class="flex flex-col gap-5">
                    @if ($full)
                        <x-ds::upgrade-prompt
                            variant="inline"
                            label="Seats"
                            :used="$seats['used']"
                            :limit="$seats['limit']"
                            unit="seats"
                            plan="Business"
                            :href="route('billing.plans')"
                            :benefits="['Up to 100 seats', 'Single sign-on', 'Custom roles']"
                        >
                            Every seat is taken, pending invitations included. Remove someone or revoke an invitation to invite again.
                        </x-ds::upgrade-prompt>
                    @else
                        <x-ds::usage-meter label="Seats" :used="$seats['used']" :limit="$seats['limit']" unit="seats" />
                    @endif

                    <form method="POST" action="{{ route('invitations.store') }}" class="flex flex-col gap-4 md:flex-row md:items-start">
                        @csrf
                        <x-ds::tag-input
                            name="emails"
                            label="Email addresses"
                            help="Press Enter or comma after each address."
                            validate="email"
                            :max="$seats['limit'] - $seats['used']"
                            :value="old('emails', [])"
                            :error="$invite->first('emails')"
                            :disabled="$full"
                            class="min-w-0 flex-1"
                        />
                        <x-ds::select name="role" label="Role" :options="$roles" :value="old('role', 'editor')" :disabled="$full" class="md:w-40" />
                        {{-- Down by a label's height, so the button lines up with the fields. --}}
                        <x-ds::button type="submit" icon="paper-airplane" :disabled="$full" class="self-start md:mt-7">Invite</x-ds::button>
                    </form>
                </div>
            </x-ds::panel>

            @if ($invitations)
                <x-ds::panel title="Pending invitations" :subtitle="count($invitations).' waiting for an answer'">
                    @foreach ($invitations as $invitation)
                        <x-ds::panel-row class="flex-wrap">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-fg">{{ $invitation['email'] }}</p>
                                <p class="text-meta text-fg-muted">{{ $roles[$invitation['role']] }} · {{ $invitation['sent'] }}</p>
                            </div>
                            @if ($invitation['expired'] ?? false)
                                <x-ds::badge tone="warning">Expired</x-ds::badge>
                            @endif
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('invitations.resend', $invitation['id']) }}">
                                    @csrf
                                    <x-ds::button type="submit" variant="secondary" size="sm">Resend</x-ds::button>
                                </form>
                                <form method="POST" action="{{ route('invitations.destroy', $invitation['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ds::confirm-button label="Revoke" question="Revoke this invitation?" variant="ghost" size="sm" />
                                </form>
                            </div>
                        </x-ds::panel-row>
                    @endforeach
                </x-ds::panel>
            @endif

            <div x-data="{ removeOpen: false, removing: { name: '', action: '' } }" class="flex flex-col gap-4">
                <h2 class="text-section text-fg">In the workspace</h2>

                <form method="GET" action="{{ route('settings.members') }}">
                    <x-ds::filter-bar label="Filters" :active="count($filtered)" :resetHref="route('settings.members')">
                        <x-slot:search>
                            <x-ds::input type="search" name="q" aria-label="Search members" placeholder="Name or email" icon="magnifying-glass" :value="$filters['q']" />
                        </x-slot:search>

                        <x-ds::input as="select" name="role" aria-label="Role">
                            <option value="">Any role</option>
                            @foreach (['owner' => 'Owner', ...$roles] as $value => $name)
                                <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $name }}</option>
                            @endforeach
                        </x-ds::input>
                        <x-ds::button type="submit" variant="secondary">Apply</x-ds::button>

                        <x-slot:applied>
                            @if ($filters['q'])
                                <x-ds::filter-chip label="Search" :value="$filters['q']" :removeHref="request()->fullUrlWithoutQuery('q')" />
                            @endif
                            @if ($filters['role'])
                                <x-ds::filter-chip label="Role" :value="ucfirst($filters['role'])" :removeHref="request()->fullUrlWithoutQuery('role')" />
                            @endif
                        </x-slot:applied>
                    </x-ds::filter-bar>
                </form>

                @if ($members->isEmpty())
                    <x-ds::empty-state icon="user-group" :title="$filtered ? 'No members match' : 'No members yet'" :description="$filtered ? 'Try another name, or any role.' : 'Invite people above and they will show up here once they accept.'">
                        @if ($filtered)
                            <x-slot:action>
                                <x-ds::button variant="secondary" :href="route('settings.members')">Clear filters</x-ds::button>
                            </x-slot:action>
                        @endif
                    </x-ds::empty-state>
                @else
                    {{-- Roles change in place and are saved together, with the save bar. --}}
                    <form id="member-roles" method="POST" action="{{ route('members.update') }}">
                        @csrf
                        @method('PUT')
                        <x-ds::table label="Members" :columns="['Member', ['label' => 'Role', 'width' => 'w-40'], 'Last active', 'Status', ['label' => '', 'width' => 'w-14']]">
                            @foreach ($members as $member)
                                @php $owner = $member['role'] === 'owner'; @endphp
                                <x-ds::table-row>
                                    <x-ds::table-cell :rowHeader="true">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-ds::avatar :name="$member['name']" size="sm" :decorative="true" />
                                            <div class="min-w-0">
                                                <p class="truncate">{{ $member['name'] }}</p>
                                                <p class="truncate text-meta font-normal text-fg-muted">{{ $member['email'] }}</p>
                                            </div>
                                        </div>
                                    </x-ds::table-cell>
                                    <x-ds::table-cell>
                                        @if ($owner)
                                            {{-- Not a control: the owner's role changes only by handing ownership over. --}}
                                            <p class="font-medium text-fg">Owner</p>
                                            <p class="whitespace-nowrap text-meta text-fg-muted">Cannot be removed</p>
                                        @else
                                            <x-ds::input as="select" :name="'roles['.$member['id'].']'" :aria-label="'Role for '.$member['name']" class="min-w-32">
                                                @foreach ($roles as $value => $name)
                                                    <option value="{{ $value }}" @selected(old('roles.'.$member['id'], $member['role']) === $value)>{{ $name }}</option>
                                                @endforeach
                                            </x-ds::input>
                                        @endif
                                    </x-ds::table-cell>
                                    <x-ds::table-cell :nowrap="true">{{ $member['active'] }}</x-ds::table-cell>
                                    <x-ds::table-cell :nowrap="true">
                                        @if ($member['status'] === 'deactivated')
                                            <x-ds::badge>Deactivated</x-ds::badge>
                                        @else
                                            <x-ds::badge tone="success" :dot="true">Active</x-ds::badge>
                                        @endif
                                    </x-ds::table-cell>
                                    <x-ds::table-cell align="right">
                                        <x-ds::dropdown>
                                            <x-slot:trigger>
                                                <x-ds::button variant="ghost" size="sm" icon="ellipsis-horizontal" :iconOnly="true" :aria-label="'Actions for '.$member['name']" />
                                            </x-slot:trigger>

                                            <x-ds::dropdown-item icon="user" :href="route('members.show', $member['id'])">View profile</x-ds::dropdown-item>
                                            @if ($owner)
                                                <x-ds::dropdown-item icon="key" :href="route('ownership.edit')">Transfer ownership</x-ds::dropdown-item>
                                                <x-ds::dropdown-item icon="user-minus" :disabled="true">Remove from workspace</x-ds::dropdown-item>
                                            @else
                                                <x-ds::dropdown-item
                                                    icon="user-minus"
                                                    tone="danger"
                                                    aria-haspopup="dialog"
                                                    x-on:click="removing = {{ Js::from(['name' => $member['name'], 'action' => route('members.destroy', $member['id'])]) }}; removeOpen = true"
                                                >Remove from workspace</x-ds::dropdown-item>
                                            @endif
                                        </x-ds::dropdown>
                                    </x-ds::table-cell>
                                </x-ds::table-row>
                            @endforeach
                        </x-ds::table>
                        <x-ds::save-bar message="Role changes not saved yet" saveLabel="Save roles" />
                    </form>

                    {{ $members->withQueryString()->links('ds::pagination') }}
                @endif

                {{-- One dialog for every row: the row's menu says who, and where the form posts. --}}
                <x-ds::modal open="removeOpen" title="Remove from workspace?" size="sm" :dismissible="false">
                    <p class="text-body text-fg-body">
                        <span x-text="removing.name" class="font-medium text-fg"></span> loses access at once and their seat is freed. Their issues and comments stay.
                    </p>
                    <form id="remove-member" method="POST" x-bind:action="removing.action">
                        @csrf
                        @method('DELETE')
                    </form>

                    <x-slot:footer>
                        <x-ds::button variant="ghost" size="sm" x-on:click="removeOpen = false">Cancel</x-ds::button>
                        <x-ds::button type="submit" form="remove-member" variant="danger" size="sm">Remove</x-ds::button>
                    </x-slot:footer>
                </x-ds::modal>
            </div>
        </div>
    </div>
</x-layouts.app>
