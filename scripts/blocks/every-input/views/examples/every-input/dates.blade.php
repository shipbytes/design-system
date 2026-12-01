<x-ds::date-picker name="season_opens" label="Season opens" help="The first sailing of the summer timetable." value="2027-04-01" />
<x-ds::date-picker name="renewal" label="Renewal date" help="Must be after today." value="2025-11-30" required error="Choose a date after today." />

<x-ds::date-picker
    name="closure"
    label="Winter closure"
    help="No sailings between these dates."
    :range="true"
    :value="['2027-01-04', '2027-01-15']"
    :presets="['next-7-days' => 'Next 7 days', 'next-30-days' => 'Next 30 days']"
/>
<x-ds::date-picker name="archived_on" label="Archived on" help="Set when a project is archived." value="2026-08-14" disabled />

<x-ds::time-picker name="first_sailing" label="First sailing" help="Every day of the season." value="06:40" :step="5" />
<x-ds::time-picker name="last_sailing" label="Last sailing" help="Before 23:00." value="23:30" max="23:00" :step="5" required error="The last sailing leaves before 23:00." />

<x-ds::calendar name="dry_dock" label="Days in dry dock" :multiple="true" :value="['2027-02-09', '2027-02-10', '2027-02-11']" month="2027-02" :disabledDays="[0]" class="md:col-span-2" />
