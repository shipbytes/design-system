<x-ds::shortcut-input name="shortcuts[search]" label="Open search" help="Press the keys you want." value="mod+k" :conflicts="['mod+j' => 'Jump to a sailing']" />
<x-ds::shortcut-input name="shortcuts[jump]" label="Jump to a sailing" help="Press the keys you want." value="mod+j" error="Ctrl+J opens downloads in most browsers. Choose another." />

<x-ds::shortcut-input name="shortcuts[help]" label="Open help" help="Set by your administrator." value="shift+?" disabled class="md:col-span-2" />

{{-- Inline edit's label names it but is not drawn, so the words are written above it. --}}
<div class="flex flex-col gap-1.5">
    <span class="text-body font-medium text-fg">Workspace short name</span>
    <x-ds::inline-edit name="short_name" label="Workspace short name" value="Tidewater" placeholder="Add a short name" />
</div>
<div class="flex flex-col gap-1.5">
    <span class="text-body font-medium text-fg">Ticket footer</span>
    <x-ds::inline-edit name="ticket_footer" label="Ticket footer" value="" placeholder="Add a footer" error="Add a footer: tickets must say who runs the service." />
</div>

<div class="flex flex-col gap-2">
    <x-ds::input as="textarea" id="notice" name="notice" label="Notice to passengers" help="Speak it or type it." :rows="3" required />
    <x-ds::dictation-button for="notice" lang="en-GB" />
</div>
{{-- So is the sortable list's. --}}
<div class="flex flex-col gap-1.5">
    <span class="text-body font-medium text-fg">Order of stops</span>
    <x-ds::sortable-list name="stops" label="Order of stops">
        <x-ds::sortable-item value="carrick">Carrick Quay</x-ds::sortable-item>
        <x-ds::sortable-item value="inchbay">Inch Bay</x-ds::sortable-item>
        <x-ds::sortable-item value="skerra">Skerra</x-ds::sortable-item>
        <x-ds::sortable-item value="kilrona" :disabled="true">Kilrona, always last</x-ds::sortable-item>
    </x-ds::sortable-list>
</div>
