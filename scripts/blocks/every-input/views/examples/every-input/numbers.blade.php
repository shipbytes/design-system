<x-ds::number-field name="seats" label="Seats" help="People who can sign in." :value="12" :min="1" :max="50" />
<x-ds::number-field name="crew" label="Crew per sailing" help="Between 2 and 8." :value="12" :min="2" :max="8" required error="Crew per sailing is at most 8." />

<x-ds::money-input name="fare" label="Adult fare" help="Before VAT." currency="GBP" locale="en-GB" value="14.50" />
<x-ds::money-input name="refund_limit" label="Refund limit" help="Refunds above this need a second person." :currencies="['GBP', 'EUR']" currency="EUR" locale="en-GB" value="-20" error="The refund limit cannot be below zero." />

<x-ds::slider name="reminder" label="Reminder before sailing" help="Set for every workspace by Pebblework." disabled :value="30" :min="0" :max="120" :step="15" showValue="inline" :format="['suffix' => ' min']" />
<x-ds::slider name="load" label="Booking window" help="How full a sailing can get before booking closes." :value="110" :min="50" :max="100" showValue="inline" :format="['suffix' => '%']" error="The booking window is at most 100%." />

<x-ds::slider
    name="price"
    label="Fares shown on the timetable"
    help="The bars are how many sailings have each fare."
    :range="true"
    :value="[10, 40]"
    :min="0"
    :max="60"
    lowLabel="Lowest fare"
    highLabel="Highest fare"
    showValue="inline"
    :format="['prefix' => '£']"
    :histogram="[2, 5, 9, 14, 11, 8, 6, 4, 3, 2, 1, 1]"
    countLabel=":count sailing|:count sailings"
    class="md:col-span-2"
/>

<x-ds::rating name="crossing" label="How was the crossing?" help="Shown to the crew, not to other passengers." :value="4" />
<x-ds::rating name="booking" label="How easy was booking?" help="One to five stars." required error="Choose a rating, or leave the survey." />
