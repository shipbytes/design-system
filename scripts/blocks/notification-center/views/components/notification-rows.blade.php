{{--
    The rows, unread first under "New", the rest under "Earlier": shared by
    the bell's panel and the notifications page. Each is a Laravel database
    notification (or an array of the same shape) whose data holds title,
    body, icon, tone and, for an invitation, its id. A row links through
    notifications.show, which marks it read and goes on to the thing.
--}}
@props(['notifications' => []])

@php
    [$new, $earlier] = collect($notifications)->partition(fn ($n) => $n['read_at'] === null);
@endphp

@foreach (['New' => $new, 'Earlier' => $earlier] as $label => $rows)
    @continue($rows->isEmpty())
    <x-ds::notification-group :label="$label">
        @foreach ($rows as $notification)
            @php $data = $notification['data']; @endphp
            <x-ds::notification-item
                :id="$notification['id']"
                :title="$data['title']"
                :href="route('notifications.show', $notification['id'])"
                :time="$notification['created_at']"
                :unread="$notification['read_at'] === null"
                :icon="$data['icon'] ?? 'bell'"
                :tone="$data['tone'] ?? 'neutral'"
                wire:key="notification-{{ $notification['id'] }}"
            >
                {{ $data['body'] ?? '' }}

                @isset($data['invitation'])
                    <x-slot:actions>
                        <form method="POST" action="{{ route('invitations.accept', $data['invitation']) }}">
                            @csrf
                            <x-ds::button type="submit" size="sm">Accept</x-ds::button>
                        </form>
                        <form method="POST" action="{{ route('invitations.decline', $data['invitation']) }}">
                            @csrf
                            <x-ds::button type="submit" size="sm" variant="secondary">Decline</x-ds::button>
                        </form>
                    </x-slot:actions>
                @endisset
            </x-ds::notification-item>
        @endforeach
    </x-ds::notification-group>
@endforeach
