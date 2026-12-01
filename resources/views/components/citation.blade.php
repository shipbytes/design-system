@props([
    /** The source's number, as the host numbers them. Required. */
    'number',
    /** The source's title: the marker's name ("Source 1: title") and, with the script, the card shown on hover and focus. */
    'title' => null,
    /** The source's URL, for the card's site and link. */
    'url' => null,
    'favicon' => null,
    'snippet' => null,
    /** Where the marker links: the source card's anchor, `#{anchor}-{number}`, unless given. */
    'href' => null,
    /** As ds::sources' `anchor`. */
    'anchor' => 'source',
    /** Show the source in a hover card on hover and focus. Needs the script; without it, the marker is the link it always is. */
    'preview' => true,
    /** The marker's name; `:number` and `:title` are filled in. */
    'nameText' => 'Source :number: :title',
])

@php
    $number = trim((string) $number);
    $title = filled($title) ? trim((string) $title) : null;
    $href = filled($href) ? (string) $href : '#'.$anchor.'-'.$number;
    $name = $title !== null
        ? str_replace([':number', ':title'], [$number, $title], (string) $nameText)
        : rtrim(str_replace([':number', ':title'], [$number, ''], (string) $nameText), ': ');
    $card = $preview && $title !== null;

    /*
     * A superscript pill, a link to the source in the list below the
     * answer, which is all it is with no script. Spans only, so it sits in
     * the paragraph it cites from.
     */
    $marker = 'inline-grid h-4 min-w-4 place-items-center rounded-full bg-fg/10 px-1 text-[0.6875rem] font-semibold tabular-nums leading-none text-fg-body no-underline hover:bg-accent hover:text-on-accent focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter';

    // A citation sits against the words and the punctuation around it, in
    // the middle of a sentence: any whitespace this view writes around the
    // marker, or hover-card writes between its trigger and its (absolutely
    // placed) panel inside its inline-block, shows as a space before the
    // comma. So it is gathered, and whitespace between tags dropped. Every
    // text in it is inside an element, so no words run together.
    ob_start();
@endphp
@if ($card)
    <x-ds::hover-card placement="top-start" width="sm" data-ds-citation="{{ $number }}" {{ $attributes->merge(['class' => 'ms-0.5 align-super']) }}>
        <x-slot:trigger><a href="{{ $href }}" aria-label="{{ $name }}" class="{{ $marker }}">{{ $number }}</a></x-slot:trigger>
        <x-ds::source-card :number="$number" :title="$title" :url="$url" :favicon="$favicon" :snippet="$snippet" variant="detailed" anchor="" :bare="true" />
    </x-ds::hover-card>
@else
    <span data-ds-citation="{{ $number }}" {{ $attributes->merge(['class' => 'ms-0.5 inline-block align-super']) }}><a href="{{ $href }}" aria-label="{{ $name }}" class="{{ $marker }}">{{ $number }}</a></span>
@endif
{!! preg_replace('/>\s+</', '><', trim(ob_get_clean())) !!}