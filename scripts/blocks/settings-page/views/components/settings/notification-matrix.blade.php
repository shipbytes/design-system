{{--
    The notification defaults, event by channel: a real table, so a screen
    reader reads each box with its row and column, and each box also
    carries the whole question as its own name. $notify is event => the
    channels that are on.

    The package's table draws its own head from `columns`, which cannot
    hold a row header, so the head and body are written here; the table
    gives the box, the border and the scroll on a narrow screen.
--}}
@props(['notify'])

@php
    $channels = ['email' => 'Email', 'push' => 'Push', 'app' => 'In app'];
    $events = [
        'assigned' => ['Assigned an issue', 'when they are assigned an issue'],
        'mentioned' => ['Mentioned', 'when they are mentioned'],
        'comment' => ['A comment on an issue they follow', 'about comments on issues they follow'],
        'status' => ['An issue they follow changes status', 'when an issue they follow changes status'],
        'cycle' => ['A cycle is ending', 'when a cycle is ending'],
    ];
    $how = ['email' => 'Email members', 'push' => 'Send a push notification', 'app' => 'Tell members in the app'];
@endphp

<x-ds::table label="Notifications new members get">
    <thead class="bg-surface-subtle">
        <tr>
            <th scope="col" class="px-4 py-3 text-left text-overline uppercase text-fg-muted">Event</th>
            @foreach ($channels as $channel)
                <th scope="col" class="whitespace-nowrap px-2 py-3 text-center text-overline uppercase text-fg-muted sm:w-28 sm:px-4">{{ $channel }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody class="divide-y divide-divider">
        @foreach ($events as $event => [$title, $when])
            <x-ds::table-row :hover="false">
                <th scope="row" class="px-4 py-3 text-left text-body font-normal text-fg">{{ $title }}</th>
                @foreach ($channels as $channel => $heading)
                    {{-- Narrower on a phone, so the events keep the room. --}}
                    <x-ds::table-cell align="center" class="max-sm:px-2">
                        <x-ds::checkbox
                            :name="'notify['.$event.'][]'"
                            :value="$channel"
                            :label="$how[$channel].' '.$when"
                            :hideLabel="true"
                            :checked="in_array($channel, $notify[$event] ?? [], true)"
                            class="justify-center"
                        />
                    </x-ds::table-cell>
                @endforeach
            </x-ds::table-row>
        @endforeach
    </tbody>
</x-ds::table>
