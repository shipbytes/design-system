<x-ds::input name="workspace" label="Workspace name" help="Shown on invoices and in emails." value="Tidewater Ferries" required />
<x-ds::input type="url" name="website" label="Website" help="Where the logo in emails links to." value="tidewater.example" error="Enter a web address that starts with https://." />

<x-ds::input type="email" name="contact" label="Contact email" help="Replies to notifications go here." autocomplete="email" />
<x-ds::input type="email" name="billing_contact" label="Billing email" help="Invoices go here." value="accounts@tidewater" error="Enter an email address like name@example.com." />

<div class="flex flex-col gap-2">
    <x-ds::input id="new-password" type="password" name="password" label="New password" help="At least 8 characters." autocomplete="new-password" :reveal="true" />
    <x-ds::password-strength for="new-password" />
</div>
<x-ds::input type="password" name="current_password" label="Current password" help="To confirm it is you." autocomplete="current-password" :reveal="true" error="That is not your current password." />

<x-ds::input type="search" name="find" label="Find a member" help="Matches names and emails." icon="magnifying-glass" value="Ines" :clearable="true" />
<x-ds::input type="tel" name="fax" label="Fax" help="Still asked for by two ports." value="Not in use" disabled />

<x-ds::input as="textarea" name="about" label="About the workspace" help="Markdown works." :rows="3">Ferry timetables, tickets and boarding passes for the islands.</x-ds::input>
<x-ds::input as="textarea" name="signature" label="Email signature" help="Up to 300 characters." :rows="3" error="Keep it to 300 characters: this is 342.">Tidewater Ferries · Harbour Office, Quay Street · Open every day from 6 in the morning until the last sailing, including bank holidays, with a reduced timetable from November to March and extra sailings in August for the festival.</x-ds::input>

<x-ds::input as="select" name="language" label="Language (native select)" help="For the interface and emails.">
    <option value="en-GB" selected>English (United Kingdom)</option>
    <option value="cy">Cymraeg</option>
    <option value="ga">Gaeilge</option>
</x-ds::input>
<x-ds::input name="workspace_id" label="Workspace ID" help="Read only. Quote it to support." value="ws_8kq2m4" readonly />
