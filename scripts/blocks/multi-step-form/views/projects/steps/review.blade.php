@php
    $plans = ['starter' => 'Starter, free', 'team' => 'Team, £8 a seat', 'business' => 'Business, £16 a seat'];
    $rows = [
        'details' => [
            'Project' => $draft['name'].' ('.$draft['key'].')',
            'Description' => $draft['description'] ?: 'None',
            'Who can see it' => $draft['visibility'] === 'workspace' ? 'Everyone in the workspace' : 'Only people you invite',
        ],
        'team' => [
            'Invitations' => $draft['invites'] ? implode(', ', $draft['invites']) : 'Nobody yet',
            'They join as' => ucfirst($draft['role']),
        ],
        'billing' => [
            'Plan' => $plans[$draft['plan']].', billed '.$draft['period'],
            'Invoices to' => $draft['billing_email'],
        ],
    ];
@endphp

<p class="text-body text-fg-muted">Nothing is created until you press Create project.</p>

<div class="mt-4 flex flex-col gap-4">
    @foreach ($rows as $section => $answers)
        <section aria-labelledby="review-{{ $section }}" class="rounded-control border border-border">
            <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2">
                <h3 id="review-{{ $section }}" class="text-section text-fg">{{ ucfirst($section) }}</h3>
                <x-ds::button variant="ghost" size="sm" :href="route('projects.create', $section)">
                    Edit<span class="sr-only"> {{ $section }}</span>
                </x-ds::button>
            </div>
            <dl class="divide-y divide-divider">
                @foreach ($answers as $label => $answer)
                    <div class="grid gap-1 px-4 py-2.5 sm:grid-cols-[10rem_1fr] sm:gap-4">
                        <dt class="text-body text-fg-muted">{{ $label }}</dt>
                        <dd class="text-body break-words text-fg">{{ $answer }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach
</div>
