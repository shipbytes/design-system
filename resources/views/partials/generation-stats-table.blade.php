{{-- ds::generation-stats as a table of label and value: the `table`
     variant, and the inside of the `popover` one. A description list, so
     every number is read with its name. --}}
<dl aria-label="{{ $label }}" class="{{ $table }}">
    @foreach ($rows as $row)
        <dt class="text-fg-muted">{{ $row['label'] }}</dt>
        <dd @class(['min-w-0 break-words text-fg', 'tabular-nums' => $row['key'] !== 'model']) @if ($row['title']) title="{{ $row['title'] }}" @endif>{{ $row['value'] }}@if (! empty($row['tableUnit']))<span class="text-fg-muted"> {{ $row['tableUnit'] }}</span>@endif</dd>
    @endforeach
    @if ($warning && $variant === 'table')
        <dt class="text-fg-muted">Finished</dt>
        <dd><x-ds::badge tone="warning" :dot="true">{{ $warning }}</x-ds::badge></dd>
    @endif
</dl>
