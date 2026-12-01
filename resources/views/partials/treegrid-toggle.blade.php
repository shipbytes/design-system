{{--
    The start of a tree table row's first cell: the indent, then the toggle,
    or a space as wide on a row with nothing under it, so the words of every
    row at a level line up. The cell's content follows in a div TreeGrid
    closes. The toggle is out of the Tab order: the row is the stop, and
    Right and Left open and close it; a pointer presses this. Its words swap
    with the row's aria-expanded, in CSS, so the name is right before the
    script and after it. Invisible, its space kept, with scripts off, or
    in a tree table set aside for a missing include (data-ds-missing), where
    every row shows.
--}}
<div class="flex items-start gap-1 ps-[calc((var(--ds-level,1)-1)*1.75rem)]">@if ($toggle)<button type="button" tabindex="-1" data-ds-treegrid-toggle class="inline-flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-chip text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-focus-ring noscript:invisible [[data-ds-missing]_&]:invisible"><span class="sr-only"><span class="group-aria-expanded/row:hidden">Expand</span><span class="hidden group-aria-expanded/row:inline">Collapse</span> {{ $name }}</span><x-ds::icon-swap from="chevron-right" to="chevron-down" preset="rotate" size="4" variant="mini" class="rtl:-scale-x-100" /></button>@else<span class="size-6 shrink-0" aria-hidden="true"></span>@endif
