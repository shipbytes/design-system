<div class="flex flex-col gap-5">
    <x-ds::input
        as="textarea"
        id="invites"
        name="invites"
        label="Invite people"
        help="Email addresses, one per line. They join when they accept."
        :rows="4"
        autocomplete="off"
        :error="$errors->first('invites')"
    >{{ old('invites', implode("\n", $draft['invites'] ?? [])) }}</x-ds::input>
    <x-ds::input as="select" id="role" name="role" label="They join as" :error="$errors->first('role')">
        @foreach (['viewer' => 'Viewer: can read and comment', 'editor' => 'Editor: can change issues', 'admin' => 'Admin: can also manage people and billing'] as $value => $label)
            <option value="{{ $value }}" @selected(old('role', $draft['role'] ?? 'editor') === $value)>{{ $label }}</option>
        @endforeach
    </x-ds::input>
</div>
