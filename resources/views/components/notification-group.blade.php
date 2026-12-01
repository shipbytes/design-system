@props([
    /** The group's heading: "Today", "Earlier". */
    'label',
])

{{-- A heading and its own list. Inside ds::notification-list, which then
     drops its single list for these. --}}
<section data-ds-notification-group {{ $attributes }}>
    <h3 class="px-4 pt-3 pb-1 text-overline uppercase text-fg-muted">{{ $label }}</h3>
    <ul class="divide-y divide-divider">
        {{ $slot }}
    </ul>
</section>
