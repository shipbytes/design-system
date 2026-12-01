<div class="flex flex-col gap-5">
    <x-ds::input
        id="name"
        name="name"
        label="Project name"
        required
        :value="old('name', $draft['name'] ?? '')"
        :error="$errors->first('name')"
    />
    <x-ds::input
        id="key"
        name="key"
        label="Key"
        help="Two to five capital letters, used in issue numbers like HBR-12."
        required
        autocapitalize="characters"
        :value="old('key', $draft['key'] ?? '')"
        :error="$errors->first('key')"
    />
    <x-ds::input
        as="textarea"
        id="description"
        name="description"
        label="Description"
        help="Optional. One or two sentences for the project list."
        :rows="3"
        :error="$errors->first('description')"
    >{{ old('description', $draft['description'] ?? '') }}</x-ds::input>
    <x-ds::radio-group label="Who can see it" :error="$errors->first('visibility')">
        @foreach (['private' => ['Only people you invite', 'Invited people and workspace admins.'], 'workspace' => ['Everyone in the workspace', 'All 24 members can find it and read its issues.']] as $value => [$label, $help])
            {{-- The first radio takes the field's id, so the error summary's link lands on it. --}}
            <x-ds::radio :id="$loop->first ? 'visibility' : 'visibility-'.$value" name="visibility" :value="$value" :label="$label" :help="$help" :checked="old('visibility', $draft['visibility'] ?? 'private') === $value" />
        @endforeach
    </x-ds::radio-group>
</div>
