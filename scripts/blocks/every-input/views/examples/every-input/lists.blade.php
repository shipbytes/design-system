@php
    $timezones = ['Europe/London' => 'London (GMT+0)', 'Europe/Dublin' => 'Dublin (GMT+0)', 'Europe/Lisbon' => 'Lisbon (GMT+0)', 'Europe/Paris' => 'Paris (GMT+1)'];
    $ports = ['ardmore' => 'Ardmore', 'carrick' => 'Carrick Quay', 'inchbay' => 'Inch Bay', 'kilrona' => 'Kilrona', 'portlee' => 'Port Lee', 'skerra' => 'Skerra'];
    $people = [
        ['id' => 1, 'label' => 'Ines Duarte', 'meta' => 'Operations'],
        ['id' => 2, 'label' => 'Olu Adeyemi', 'meta' => 'Engineering'],
        ['id' => 3, 'label' => 'Kai Lindqvist', 'meta' => 'Support'],
    ];
@endphp

<x-ds::select name="timezone" label="Time zone" help="Sailing times are shown in this zone." :options="$timezones" value="Europe/London" />
<x-ds::select name="currency_zone" label="Invoice time zone" help="When a day's invoices close." :options="$timezones" placeholder="Choose a time zone" required error="Choose the time zone invoices close in." />

<x-ds::combobox name="home_port" label="Home port" help="Type to search." :options="$ports" value="carrick" />
<x-ds::combobox name="ports" label="Ports served" help="Choose any number." :options="$ports" :multiple="true" :value="[]" error="Choose at least one port." />

<x-ds::tag-input name="domains" label="Allowed email domains" help="Press Enter or comma after each." :value="['tidewater.example', 'islandlines.example']" />
<x-ds::tag-input name="invite" label="Invite by email" help="Press Enter or comma after each address." validate="email" :value="['ines.duarte@example.com', 'olu@example']" error="olu@example is not an email address." />

<x-ds::mention-input name="welcome" label="Welcome message" help="Type @ to mention someone." :items="$people" :rows="3" value="Welcome aboard. Ask @Ines Duarte about timetables." />
<x-ds::mention-input name="handover" label="Handover note" help="Who picks this up, and what is left." :items="$people" :rows="3" disabled value="Kept by the previous administrator." />
