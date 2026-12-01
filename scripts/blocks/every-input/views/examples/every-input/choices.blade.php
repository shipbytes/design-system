<div class="flex flex-col gap-3">
    <x-ds::checkbox name="digest" value="1" label="Send a weekly digest" help="Mondays, before 8 in the morning." :checked="true" />
    <x-ds::checkbox name="beta" value="1" label="Try new features early" help="Ask your administrator to turn this on." disabled />
</div>
<x-ds::checkbox name="agree" value="1" label="I understand that changes apply to every project" help="Required before saving." required error="Tick this to save." />

<x-ds::radio-group label="Week starts on" help="For calendars and reports.">
    <x-ds::radio name="week_start" value="monday" label="Monday" :checked="true" />
    <x-ds::radio name="week_start" value="sunday" label="Sunday" />
    <x-ds::radio name="week_start" value="saturday" label="Saturday" help="Not offered in your region." disabled />
</x-ds::radio-group>
<x-ds::radio-group label="Time format" help="How times are written everywhere." error="Choose how times are written.">
    <x-ds::radio name="time_format" value="24" label="24-hour, 14:30" required />
    <x-ds::radio name="time_format" value="12" label="12-hour, 2:30 pm" required />
</x-ds::radio-group>

<x-ds::radio-cards name="support" label="Support plan" help="Billed with the workspace." :columns="3" class="md:col-span-2">
    <x-ds::radio-card value="community" title="Community" description="The forum and the help centre." :checked="true">
        <x-slot:meta>Free</x-slot:meta>
    </x-ds::radio-card>
    <x-ds::radio-card value="priority" title="Priority" description="Email, answered within a working day.">
        <x-slot:meta>£40 a month</x-slot:meta>
    </x-ds::radio-card>
    <x-ds::radio-card value="dedicated" title="Dedicated" description="A named engineer and a phone line." disabled>
        <x-slot:meta>Business</x-slot:meta>
    </x-ds::radio-card>
</x-ds::radio-cards>
<x-ds::radio-cards name="region" label="Where your data is kept" help="Cannot be changed later." :columns="2" error="Choose where your data is kept." class="md:col-span-2">
    <x-ds::radio-card value="uk" title="United Kingdom" description="London and Manchester." />
    <x-ds::radio-card value="eu" title="European Union" description="Dublin and Frankfurt." />
</x-ds::radio-cards>

<div class="flex flex-col gap-4">
    <x-ds::switch name="public" label="Public profile" help="Anyone with the link can see the timetable." :checked="true" />
    <x-ds::switch name="sso" label="Single sign-on" help="On the Business plan." disabled />
</div>
{{-- The toggle group's label names it but is not drawn, so the words are written above it. --}}
<div class="flex flex-col items-start">
    <span class="mb-2 block text-meta font-medium text-fg-muted">Default text alignment</span>
    <x-ds::toggle-group label="Default text alignment" name="align">
        <x-ds::toggle value="left" icon="bars-3-bottom-left" label="Left" :iconOnly="true" :pressed="true" />
        <x-ds::toggle value="center" icon="bars-3" label="Centre" :iconOnly="true" />
        <x-ds::toggle value="right" icon="bars-3-bottom-right" label="Right" :iconOnly="true" />
    </x-ds::toggle-group>
</div>

<x-ds::segmented-control name="density" label="Density">
    <x-ds::segment value="comfortable" :checked="true">Comfortable</x-ds::segment>
    <x-ds::segment value="compact">Compact</x-ds::segment>
</x-ds::segmented-control>
<x-ds::chip-group name="channels" label="Notify me by" :multiple="true">
    <x-ds::chip value="email" :checked="true">Email</x-ds::chip>
    <x-ds::chip value="push" :checked="true">Push</x-ds::chip>
    <x-ds::chip value="sms" disabled>Text message</x-ds::chip>
</x-ds::chip-group>
