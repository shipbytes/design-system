@props([
    /** top-right | top-center | bottom-right | bottom-center */
    'position' => 'bottom-right',
    /** The region's name in a landmark list. */
    'label' => 'Notifications',
    /**
     * A message flashed to this page load (`session('status')`), shown as a
     * toast a moment after Alpine starts, so the region announces it: a toast
     * that arrives with the page is not read. Null or empty: nothing. Needs
     * Alpine; without it there is no toast.
     */
    'flash' => null,
    /** The flashed toast's tone, title and time on screen. */
    'flashTone' => 'success',
    'flashTitle' => null,
    'flashDuration' => 5000,
])

@php
    $positions = [
        'top-right' => 'top-0 right-0 items-end',
        'top-center' => 'top-0 left-1/2 -translate-x-1/2 items-center',
        'bottom-right' => 'bottom-0 right-0 items-end',
        'bottom-center' => 'bottom-0 left-1/2 -translate-x-1/2 items-center',
    ];

    $place = $positions[$position] ?? $positions['bottom-right'];

    // Put in after Alpine starts, and a beat later: a live region announces
    // what is added to it, and a screen reader is still reading the new page
    // at the moment Alpine starts. Echoed after the slot, so a region with no
    // flash is what it always was.
    $flashed = filled($flash)
        ? \Illuminate\Support\Facades\Blade::render(
            '<div x-data="{ dsFlash: false }" x-init="setTimeout(() => dsFlash = true, 200)" class="contents" data-ds-toast-flash><template x-if="dsFlash"><x-ds::toast :tone="$tone" :title="$title" :duration="$duration" dismiss="dsFlash = false">{{ $message }}</x-ds::toast></template></div>',
            ['tone' => $flashTone, 'title' => $flashTitle, 'duration' => $flashDuration, 'message' => $flash],
        )
        : '';
@endphp

{{--
    The region is rendered ALWAYS and empty most of the time.

    A live region only announces content that arrives after it is already in the
    document. Render the region at the same moment as the first toast and the
    first toast is silent — which is the one a reader most needs to hear.

    `polite`, not `assertive`: a toast reports something that already happened.
    Anything that must interrupt is not a toast, it is an alert or a modal.

    pointer-events-none on the region and auto on the toasts, so the empty
    container never swallows clicks on the page underneath it.
--}}
<div
    {{ $attributes->merge([
        'class' => "pointer-events-none fixed z-50 flex max-h-screen w-full max-w-sm flex-col gap-2 p-4 {$place}",
    ]) }}
    role="region"
    aria-label="{{ $label }}"
    aria-live="polite"
    aria-relevant="additions"
>
    {{ $slot }}{!! $flashed !!}
</div>
