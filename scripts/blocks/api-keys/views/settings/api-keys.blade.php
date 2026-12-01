{{--
    The keys people create to call Pebblework's API. A key's secret is
    shown once, on the page the create redirects to, from the session;
    after that only its last four characters are kept to show. The
    controller passes $keys (filtered by $status: all, active, expired or
    revoked) and $counts.
--}}
@php
    $scopes = [
        'projects:read' => ['Read projects', 'Names, members and settings of every project.'],
        'issues:read' => ['Read issues', 'Issues, comments and their history.'],
        'issues:write' => ['Change issues', 'Open, edit, assign and close issues.'],
        'members:read' => ['Read members', 'Names, emails and roles.'],
    ];
    $statuses = ['all' => 'All', 'active' => 'Active', 'expired' => 'Expired', 'revoked' => 'Revoked'];
    $create = $errors->createKey;
    $new = session('newKey');
@endphp

<x-layouts.app title="API keys">
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <x-settings.nav />

        <div x-data="{ createOpen: @js($create->any()) }" class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header title="API keys" description="Keys for your own scripts and tools to call the Pebblework API as this workspace.">
                <x-slot:actions>
                    <x-ds::button icon="plus" aria-haspopup="dialog" x-on:click="createOpen = true">Create key</x-ds::button>
                </x-slot:actions>
            </x-ds::page-header>

            @if ($new)
                <x-ds::panel :title="$new['name'].' is ready'" icon="key" iconTone="success" body="plain">
                    <div class="flex flex-col gap-4">
                        <x-ds::alert tone="warning" title="Copy the key now. You will not see it again.">
                            We keep only a fingerprint of it. If it is lost, revoke it and create another.
                        </x-ds::alert>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                            <x-ds::input id="new-key" label="Your new key" :value="$new['token']" readonly autocomplete="off" spellcheck="false" class="min-w-0 flex-1" />
                            <x-ds::copy-button target="new-key" label="Copy key" class="self-start sm:self-auto" />
                        </div>
                    </div>
                </x-ds::panel>
            @endif

            @if ($counts['all'] === 0)
                <x-ds::empty-state icon="key" title="No API keys yet" description="Create one for each script or tool, so you can revoke one without stopping the others.">
                    <x-slot:action>
                        <x-ds::button icon="plus" aria-haspopup="dialog" x-on:click="createOpen = true">Create key</x-ds::button>
                    </x-slot:action>
                </x-ds::empty-state>
            @else
                <div class="flex flex-col gap-4">
                    <x-ds::tabs label="Which keys" :navigation="true">
                        @foreach ($statuses as $value => $label)
                            <x-ds::tab :href="route('settings.api-keys', $value === 'all' ? [] : ['status' => $value])" :active="$status === $value" :count="$counts[$value]">{{ $label }}</x-ds::tab>
                        @endforeach
                    </x-ds::tabs>

                    @if ($keys === [])
                        <x-ds::empty-state icon="key" :title="'No '.strtolower($statuses[$status]).' keys'" description="Keys show here once they are." />
                    @else
                        <x-ds::table label="API keys" :columns="['Name', 'Can', 'Last used', 'Status', ['label' => '', 'width' => 'w-24']]">
                            @foreach ($keys as $key)
                                @php $live = $key['status'] === 'active'; @endphp
                                <x-ds::table-row>
                                    <x-ds::table-cell>
                                        <p @class(['font-medium', 'text-fg' => $live, 'text-fg-muted' => ! $live])>{{ $key['name'] }}</p>
                                        {{-- Never the key: the server keeps only a hash, and the last four characters to show here. --}}
                                        <p class="whitespace-nowrap text-meta text-fg-muted"><code class="font-mono">pw_live_…{{ $key['hint'] }}</code> · Created {{ $key['created'] }}</p>
                                    </x-ds::table-cell>
                                    <x-ds::table-cell>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($key['scopes'] as $scope)
                                                <x-ds::badge>{{ $scope }}</x-ds::badge>
                                            @endforeach
                                        </div>
                                    </x-ds::table-cell>
                                    <x-ds::table-cell :nowrap="true">
                                        <p>{{ $key['used'] ?? 'Never used' }}</p>
                                        <p class="text-meta text-fg-muted">{{ $key['expires'] ? ($key['status'] === 'expired' ? 'Expired ' : 'Expires ').$key['expires'] : 'Never expires' }}</p>
                                    </x-ds::table-cell>
                                    <x-ds::table-cell :nowrap="true">
                                        @switch ($key['status'])
                                            @case ('expired')
                                                <x-ds::badge tone="warning">Expired</x-ds::badge>
                                                @break
                                            @case ('revoked')
                                                <x-ds::badge tone="danger">Revoked</x-ds::badge>
                                                @break
                                            @default
                                                <x-ds::badge tone="success" :dot="true">Active</x-ds::badge>
                                        @endswitch
                                    </x-ds::table-cell>
                                    <x-ds::table-cell align="right" :nowrap="true">
                                        @if ($live)
                                            <form method="POST" action="{{ route('api-keys.destroy', $key['id']) }}" class="flex justify-end">
                                                @csrf
                                                @method('DELETE')
                                                <x-ds::confirm-button label="Revoke" question="Revoke {{ $key['name'] }}? It stops working at once." variant="ghost" size="sm" />
                                            </form>
                                        @endif
                                    </x-ds::table-cell>
                                </x-ds::table-row>
                            @endforeach
                        </x-ds::table>
                    @endif
                </div>
            @endif

            <x-ds::modal open="createOpen" title="Create an API key" description="Give it only what the script needs. You will see the key once, after this." size="md">
                <form id="create-key" method="POST" action="{{ route('api-keys.store') }}" class="flex flex-col gap-5">
                    @csrf
                    <x-ds::input name="name" label="Name" help="What uses it, like “Deploy bot”." required :value="old('name')" :error="$create->first('name')" />

                    {{-- No checkbox group in the package: a fieldset names the boxes, and its error is said with them. --}}
                    <fieldset @if ($create->has('scopes')) aria-describedby="scopes-error" @endif>
                        <legend class="text-body font-medium text-fg">It can</legend>
                        <div class="mt-3 flex flex-col gap-3">
                            @foreach ($scopes as $value => [$label, $help])
                                <x-ds::checkbox name="scopes[]" :value="$value" :label="$label" :help="$help" :checked="in_array($value, old('scopes', []), true)" />
                            @endforeach
                        </div>
                        @if ($create->has('scopes'))
                            <p id="scopes-error" class="mt-2 text-meta text-danger">{{ $create->first('scopes') }}</p>
                        @endif
                    </fieldset>

                    <x-ds::select name="expires" label="Expires" :options="['30' => 'In 30 days', '90' => 'In 90 days', '365' => 'In a year', 'never' => 'Never']" :value="old('expires', '90')" help="An expired key stops working; create a new one to carry on." />
                </form>

                <x-slot:footer>
                    <x-ds::button variant="ghost" size="sm" x-on:click="createOpen = false">Cancel</x-ds::button>
                    <x-ds::button type="submit" form="create-key" size="sm">Create key</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>
</x-layouts.app>
