<div class="flex flex-col gap-6">
    <x-ds::radio-cards name="plan" label="Plan" :columns="3" :error="$errors->first('plan')">
        @foreach ([
            'starter' => ['Starter', 'Up to 5 people, 3 months of history.', '£0'],
            'team' => ['Team', 'Unlimited people and history.', '£8 a seat'],
            'business' => ['Business', 'Single sign-on and audit logs.', '£16 a seat'],
        ] as $value => [$title, $description, $price])
            <x-ds::radio-card :id="$loop->first ? 'plan' : 'plan-'.$value" :value="$value" :title="$title" :description="$description" :checked="old('plan', $draft['plan'] ?? 'team') === $value">
                <x-slot:meta>{{ $price }}</x-slot:meta>
            </x-ds::radio-card>
        @endforeach
    </x-ds::radio-cards>
    <x-ds::segmented-control name="period" label="Billed">
        <x-ds::segment value="monthly" :checked="old('period', $draft['period'] ?? 'yearly') === 'monthly'">Monthly</x-ds::segment>
        <x-ds::segment value="yearly" :checked="old('period', $draft['period'] ?? 'yearly') === 'yearly'">Yearly, two months free</x-ds::segment>
    </x-ds::segmented-control>
    <x-ds::input
        id="billing_email"
        type="email"
        name="billing_email"
        label="Send invoices to"
        autocomplete="email"
        :value="old('billing_email', $draft['billing_email'] ?? '')"
        :error="$errors->first('billing_email')"
    />
</div>
