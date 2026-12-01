@props([
    /**
     * The providers, as rows: `id` (a slug: the field posts as keys[id] and
     * its buttons as intent[id]), `provider` (the name shown), and any of
     * ds::api-key-field's `hint`, `status`, `message`, `help`, `error`,
     * `prefix`, `logo`, `test`.
     */
    'providers' => [],
    /** A URL: the panel is one form posting there, every field in it. */
    'action' => null,
    /** The panel's heading. */
    'title' => 'API keys',
    /** A line under the heading. */
    'description' => null,
])

@php
    $form = filled($action);
    $token = $form ? rescue(fn () => csrf_token(), null, false) : null;
    $id = $attributes->get('id') ?? 'ds-keys-'.substr(md5($title.json_encode($providers)), 0, 8);
    $rows = [];
    foreach (is_iterable($providers) ? $providers : [] as $row) {
        $row = (array) $row;
        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($row['id'] ?? $row['provider'] ?? count($rows)));
        $rows[] = $row + ['id' => $slug, 'slug' => $slug];
    }
@endphp

{{-- One form for every provider, when given an action: each field posts
     as keys[id] and each button as intent[id], so the server reads which
     provider and what to do from one request. --}}
<section aria-labelledby="{{ $id }}-title" {{ $attributes->except('id')->merge(['id' => $id, 'data-ds-provider-keys' => true, 'class' => 'rounded-panel border border-border bg-surface']) }}>
    <header class="border-b border-divider px-4 py-3">
        <h2 id="{{ $id }}-title" class="text-section font-semibold text-fg">{{ $title }}</h2>
        @if (filled($description))
            <p class="mt-0.5 text-meta text-fg-muted">{{ $description }}</p>
        @endif
    </header>
    <{{ $form ? 'form' : 'div' }} @if ($form) method="post" action="{{ $action }}" @endif>
        @if ($token)<input type="hidden" name="_token" value="{{ $token }}" autocomplete="off" />@endif
        <ul class="divide-y divide-divider">
            @foreach ($rows as $row)
                <li class="px-4 py-4">
                    <x-ds::api-key-field
                        :id="$id.'-'.$row['slug']"
                        :provider="$row['provider'] ?? $row['id']"
                        :name="'keys['.$row['slug'].']'"
                        :intent="'intent['.$row['slug'].']'"
                        :hint="$row['hint'] ?? null"
                        :status="$row['status'] ?? null"
                        :message="$row['message'] ?? null"
                        :help="$row['help'] ?? null"
                        :error="$row['error'] ?? null"
                        :prefix="$row['prefix'] ?? null"
                        :logo="$row['logo'] ?? null"
                        :test="(bool) ($row['test'] ?? false)"
                    />
                </li>
            @endforeach
        </ul>
        @if ($form)
            <div class="flex justify-end border-t border-divider px-4 py-3">
                <x-ds::button type="submit" name="intent[all]" value="save">Save keys</x-ds::button>
            </div>
        @endif
    </{{ $form ? 'form' : 'div' }}>
</section>
