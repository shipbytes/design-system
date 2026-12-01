<x-ds::phone-input name="phone" label="Phone" help="For sailing cancellations." country="GB" :preferred="['GB', 'IE']" value="+44 7700 900461" />
<x-ds::phone-input name="harbour_phone" label="Harbour office" help="Shown on tickets." country="IE" value="+353 1 555 01" required error="This number is too short for Ireland." />

<x-ds::phone-input name="old_phone" label="Previous phone" help="Kept for six months after a change." country="GB" value="+44 7700 900123" disabled class="md:col-span-2" />

<x-ds::otp-input name="code" label="Code from your app" help="To confirm the change of owner." />
<x-ds::otp-input name="sms_code" label="Code by text message" help="Sent to the number ending 461." value="381" error="That code has expired. We sent a new one." />

<x-ds::api-key-field provider="Coastline Maps" name="maps_key" help="For the harbour maps on tickets." hint="cm_live…9f3a" status="valid" prefix="cm_live_" :test="true" />
<x-ds::api-key-field provider="Tally Payments" name="payments_key" help="From the Developers page of your Tally account." prefix="tp_" error="Tally rejected this key. Check you copied all of it." />
