{{-- ds::api-key-field's input row: the new key, and Test and Save beside
     it. A partial so the first key and a replacement draw one row, each
     inside an element of its own. --}}
<div class="flex min-w-0 items-start gap-2">
    <x-ds::input type="password" :reveal="true" :revealLabel="$revealLabel" :id="$id" :disabled="$disabled" class="min-w-0 flex-1" :attributes="$control" />
    @if ($hint === null)
        @if ($testSlot)
            {{ $test }}
        @elseif ($test)
            <x-ds::button type="submit" variant="secondary" :name="$intent" value="test" :disabled="$disabled" :attributes="$testing">{{ $testLabel }}</x-ds::button>
        @endif
    @endif
    @if ($form)
        <x-ds::button type="submit" :name="$intent" value="save" :disabled="$disabled">{{ $saveLabel }}</x-ds::button>
    @endif
</div>
