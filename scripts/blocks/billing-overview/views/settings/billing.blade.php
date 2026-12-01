{{--
    What the workspace pays for and what it has paid: the plan, what it has
    used of it, the card, who the invoices are made out to, and the
    invoices. The controller passes $subscription, $usage (label, used,
    limit, unit, and full: what happens at the limit), $card (last4 and expires, or null), $details and
    $invoices (a paginator). Amounts are in minor units, as the payment
    provider keeps them.
--}}
@php
    $money = fn (int $minor) => \Shipbytes\BladeUi\Support\Money::format($minor, $subscription['currency'], 'en-GB', minor: true, symbol: 'symbol');
    $date = fn (?string $day) => $day ? \Illuminate\Support\Carbon::parse($day)->format('j F Y') : null;

    $status = $subscription['status'];
    $trialing = $status === 'trialing';
    $ending = $subscription['ends'] !== null;
    $total = $subscription['price'] * $subscription['seats'];

    $invoiceStatus = [
        'paid' => ['Paid', 'success'],
        'open' => ['Due', 'warning'],
        'failed' => ['Payment failed', 'danger'],
        'void' => ['Void', 'neutral'],
    ];
@endphp

<x-layouts.app title="Billing">
    <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
        <x-settings.nav />

        <div x-data="{ cancelOpen: false, cardOpen: false }" class="flex min-w-0 flex-1 flex-col gap-6">
            <x-ds::page-header title="Billing" description="The plan Tidewater Ferries is on, what it has used, and every invoice." />

            @if ($status === 'past_due')
                <x-ds::alert tone="danger" title="The last payment did not go through">
                    <p>The bank declined {{ $money($total) }} for December. Update the card by {{ $date($subscription['retryBy']) }} to keep the Team plan; we will try again then.</p>
                    <x-slot:actions>
                        <x-ds::button variant="secondary" size="sm" :href="route('billing.portal')" x-on:click.prevent="cardOpen = true" aria-haspopup="dialog">Update card</x-ds::button>
                    </x-slot:actions>
                </x-ds::alert>
            @elseif ($ending)
                <x-ds::alert tone="warning" title="The Team plan ends on {{ $date($subscription['ends']) }}">
                    <p>Until then nothing changes. After it, the workspace moves to the Free plan: 5 seats and 2 GB of files, and members past the fifth can only read.</p>
                    <x-slot:actions>
                        <form method="POST" action="{{ route('billing.subscription.resume') }}">
                            @csrf
                            <x-ds::button type="submit" variant="secondary" size="sm">Keep the Team plan</x-ds::button>
                        </form>
                    </x-slot:actions>
                </x-ds::alert>
            @endif

            @if ($trialing)
                <x-ds::trial-banner
                    variant="card"
                    :daysLeft="$subscription['trialDaysLeft']"
                    :total="14"
                    :href="route('billing.plans')"
                    actionLabel="Choose a plan"
                />
            @endif

            <x-ds::panel title="Plan" body="plain">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="text-title text-fg">{{ $subscription['plan'] }}</span>
                            @if ($trialing)
                                <x-ds::badge tone="accent">Trial</x-ds::badge>
                            @elseif ($status === 'past_due')
                                <x-ds::badge tone="danger" :dot="true">Payment overdue</x-ds::badge>
                            @elseif ($ending)
                                <x-ds::badge tone="warning">Cancelled</x-ds::badge>
                            @else
                                <x-ds::badge tone="success" :dot="true">Active</x-ds::badge>
                            @endif
                        </p>
                        <p class="mt-1 text-body text-fg-body">
                            <span class="font-medium text-fg tabular-nums">{{ $money($total) }}</span> a month:
                            {{ $subscription['seats'] }} seats at {{ $money($subscription['price']) }}
                        </p>
                        <p class="mt-1 text-meta text-fg-muted">
                            @if ($trialing)
                                Free until {{ $date($subscription['trialEnds']) }}. Add a card to stay on Team after that.
                            @elseif ($ending)
                                Ends on {{ $date($subscription['ends']) }}, with no further charge.
                            @else
                                Renews on {{ $date($subscription['renews']) }}. Seats added before then are charged pro rata.
                            @endif
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <x-ds::button variant="secondary" :href="route('billing.plans')">Change plan</x-ds::button>
                        @unless ($trialing || $ending)
                            {{-- A link to the host's own confirmation page, which the dialog takes over when the script is there. --}}
                            <x-ds::button variant="ghost" tone="danger" :href="route('billing.cancel')" x-on:click.prevent="cancelOpen = true" aria-haspopup="dialog">Cancel plan</x-ds::button>
                        @endunless
                    </div>
                </div>
            </x-ds::panel>

            <x-ds::panel title="Usage" body="plain">
                <div class="flex flex-col gap-5">
                    @foreach ($usage as $limit)
                        {{-- Nine tenths used, the meter becomes the way to more; at eight it only turns amber. --}}
                        @if ($limit['used'] / $limit['limit'] >= 0.9)
                            <x-ds::upgrade-prompt
                                variant="inline"
                                :label="$limit['label']"
                                :used="$limit['used']"
                                :limit="$limit['limit']"
                                :unit="$limit['unit']"
                                plan="Business"
                                :href="route('billing.plans')"
                                :benefits="['500,000 API calls a month', '100 seats', '1 TB of files']"
                            >
                                {{ $limit['full'] }}
                            </x-ds::upgrade-prompt>
                        @else
                            <x-ds::usage-meter :label="$limit['label']" :used="$limit['used']" :limit="$limit['limit']" :unit="$limit['unit']" />
                        @endif
                    @endforeach
                </div>
            </x-ds::panel>

            <div class="grid gap-6 md:grid-cols-2">
                <x-ds::panel title="Payment method" body="plain">
                    {{-- Words, not a brand's mark: the card's last four digits and when it expires are what a reader checks. --}}
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-ds::icon name="credit-card" class="shrink-0 text-fg-muted" />
                            @if ($card)
                                <div class="min-w-0">
                                    <p class="font-medium text-fg">Card ending {{ $card['last4'] }}</p>
                                    <p class="text-meta text-fg-muted">Expires {{ $card['expires'] }}</p>
                                </div>
                            @else
                                <p class="text-fg-muted">No card yet</p>
                            @endif
                        </div>
                        <x-ds::button variant="secondary" size="sm" :href="route('billing.portal')" x-on:click.prevent="cardOpen = true" aria-haspopup="dialog">{{ $card ? 'Update card' : 'Add a card' }}</x-ds::button>
                    </div>
                </x-ds::panel>

                <x-ds::panel title="Billing details" action="Edit" :actionHref="route('billing.details.edit')" body="plain">
                    <address class="text-body not-italic text-fg-body">
                        <span class="font-medium text-fg">{{ $details['name'] }}</span><br>
                        @foreach ($details['address'] as $line)
                            {{ $line }}<br>
                        @endforeach
                    </address>
                    <p class="mt-2 text-meta text-fg-muted">Invoices go to {{ $details['email'] }} · VAT {{ $details['tax'] }}</p>
                </x-ds::panel>
            </div>

            <section aria-labelledby="invoices-heading" class="flex flex-col gap-4">
                <h2 id="invoices-heading" class="text-section text-fg">Invoices</h2>

                <x-ds::table label="Invoices" :columns="['Invoice', 'Date', ['label' => 'Amount', 'align' => 'right'], 'Status', ['label' => '', 'width' => 'w-14']]">
                    @forelse ($invoices as $invoice)
                        @php [$word, $tone] = $invoiceStatus[$invoice['status']]; @endphp
                        <x-ds::table-row>
                            <x-ds::table-cell :rowHeader="true" :nowrap="true" class="tabular-nums">{{ $invoice['number'] }}</x-ds::table-cell>
                            <x-ds::table-cell :nowrap="true">{{ $date($invoice['date']) }}</x-ds::table-cell>
                            <x-ds::table-cell align="right" :nowrap="true" class="tabular-nums">{{ $money($invoice['total']) }}</x-ds::table-cell>
                            <x-ds::table-cell :nowrap="true"><x-ds::badge :tone="$tone">{{ $word }}</x-ds::badge></x-ds::table-cell>
                            <x-ds::table-cell align="right">
                                <x-ds::button
                                    variant="ghost"
                                    size="sm"
                                    icon="arrow-down-tray"
                                    :iconOnly="true"
                                    :href="route('billing.invoices.show', $invoice['id'])"
                                    :aria-label="'Download invoice '.$invoice['number'].' (PDF)'"
                                />
                            </x-ds::table-cell>
                        </x-ds::table-row>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ds::empty-state
                                    icon="document-text"
                                    title="No invoices yet"
                                    :description="$trialing ? 'The first one comes when the trial ends and the plan starts.' : 'Each month’s invoice shows up here once it is issued.'"
                                    :bare="true"
                                />
                            </td>
                        </tr>
                    @endforelse
                </x-ds::table>

                {{ $invoices->links('ds::pagination') }}
            </section>

            @unless ($trialing || $ending)
            <x-ds::modal open="cancelOpen" title="Cancel the Team plan?" size="sm">
                <p class="text-body text-fg-body">
                    Tidewater Ferries keeps Team until {{ $date($subscription['renews']) }} and is not charged again. After that it moves to the Free plan. You can change your mind until then.
                </p>
                <form id="cancel-plan" method="POST" action="{{ route('billing.subscription.destroy') }}">
                    @csrf
                    @method('DELETE')
                </form>

                <x-slot:footer>
                    <x-ds::button variant="ghost" size="sm" x-on:click="cancelOpen = false">Keep the plan</x-ds::button>
                    <x-ds::button type="submit" form="cancel-plan" variant="danger" size="sm">Cancel plan</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
            @endunless

            {{--
                No card fields here: the payment provider's own hosted fields
                mount in #payment-element, so the number never reaches this
                app. The skeleton holds their place until they load.
            --}}
            <x-ds::modal open="cardOpen" :title="$card ? 'Update the card' : 'Add a card'" size="sm">
                <form id="card-form" method="POST" action="{{ route('billing.card.update') }}" class="flex flex-col gap-3">
                    @csrf
                    @method('PUT')
                    <p class="text-body text-fg-body">The card is charged {{ $money($total) }} a month from the next renewal. Card details go straight to our payment provider.</p>
                    <div id="payment-element">
                        <x-ds::skeleton variant="block" size="lg" />
                    </div>
                    <input type="hidden" name="payment_method">
                </form>

                <x-slot:footer>
                    <x-ds::button variant="ghost" size="sm" x-on:click="cardOpen = false">Cancel</x-ds::button>
                    <x-ds::button type="submit" form="card-form" size="sm">Save card</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>
</x-layouts.app>
