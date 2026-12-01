{{--
    Turning on two-factor authentication, one step per request: $step is
    scan, confirm or codes. The controller passes $qrSvg and $setupKey (from
    Fortify's TwoFactorAuthenticatable) for the first, and $recoveryCodes for
    the last.
--}}
@php
    $steps = ['scan' => 'Scan the code', 'confirm' => 'Enter a code', 'codes' => 'Save recovery codes'];
    $position = array_search($step, array_keys($steps)) + 1;
    $status = fn (int $n) => $n < $position ? 'complete' : ($n === $position ? 'current' : 'upcoming');
@endphp

<x-layouts.base :title="'Two-factor authentication, step '.$position.' of 3'">
    <main class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-10 sm:py-16">
        <x-ds::page-header
            title="Turn on two-factor authentication"
            description="After your password, Pebblework will ask for a code from an app on your phone."
            :backHref="route('settings.security')"
            backLabel="Security"
        />

        <x-ds::panel body="plain">
            <x-ds::stepper label="Setup progress">
                {{-- Back to the code from step 2 only: once confirmed, the secret is set. --}}
                <x-ds::step title="Scan the code" :status="$status(1)" :href="$step === 'confirm' ? route('two-factor.setup', ['step' => 'scan']) : null" />
                <x-ds::step title="Enter a code" :status="$status(2)" />
                <x-ds::step title="Save recovery codes" :status="$status(3)" />
            </x-ds::stepper>

            <h2 class="mt-8 text-title text-fg">Step {{ $position }} of 3: {{ $steps[$step] }}</h2>

            @if ($step === 'scan')
                <p class="mt-1 text-body text-fg-muted">
                    Open your authenticator app, add an account, and scan this code with your phone's camera.
                </p>

                <div class="mt-6 flex flex-col gap-6 sm:flex-row sm:items-start">
                    {{-- White in both themes: not every camera app reads a light-on-dark code. --}}
                    <div role="img" aria-label="QR code for adding Pebblework to an authenticator app" class="size-44 shrink-0 rounded-control border border-border bg-white p-3 *:size-full">
                        {!! $qrSvg !!}
                    </div>

                    <div class="min-w-0">
                        <p class="text-body font-medium text-fg">Can't scan it?</p>
                        <p class="mt-1 text-body text-fg-muted">Choose "Enter a setup key" in the app and type this key:</p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <code id="setup-key" class="rounded-control bg-surface-sunken px-3 py-2 font-mono text-body break-all text-fg">{{ trim(chunk_split($setupKey, 4, ' ')) }}</code>
                            <x-ds::copy-button :value="$setupKey" label="Copy key" size="sm" />
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end border-t border-divider pt-5">
                    <x-ds::button :href="route('two-factor.setup', ['step' => 'confirm'])">Continue</x-ds::button>
                </div>
            @elseif ($step === 'confirm')
                <p class="mt-1 text-body text-fg-muted">Type the six-digit code your app shows for Pebblework.</p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-6">
                    @csrf
                    <x-ds::otp-input
                        name="code"
                        label="Code from your app"
                        help="The code changes every 30 seconds. Any current one works."
                        :error="$errors->confirmTwoFactorAuthentication->first('code')"
                        autofocus
                        @complete="$el.form.requestSubmit()"
                    />

                    <div class="mt-8 flex justify-between gap-3 border-t border-divider pt-5">
                        <x-ds::button variant="secondary" :href="route('two-factor.setup', ['step' => 'scan'])">Back</x-ds::button>
                        <x-ds::button type="submit">Verify</x-ds::button>
                    </div>
                </form>
            @else
                <p class="mt-1 text-body text-fg-muted">
                    If you lose your phone, each of these codes signs you in once. Keep them somewhere other than this computer.
                </p>

                <ul id="recovery-codes" aria-label="Recovery codes" class="mt-5 grid grid-cols-1 gap-x-8 gap-y-1 rounded-control bg-surface-sunken px-4 py-3 font-mono text-body text-fg sm:grid-cols-2">
                    @foreach ($recoveryCodes as $code)
                        <li>{{ $code }}</li>
                    @endforeach
                </ul>

                <div class="mt-3 flex flex-wrap gap-2">
                    <x-ds::copy-button :value="implode(PHP_EOL, $recoveryCodes)" label="Copy codes" size="sm" />
                    <x-ds::button
                        variant="secondary"
                        size="sm"
                        icon="arrow-down-tray"
                        href="data:text/plain;charset=utf-8,{{ rawurlencode(implode(PHP_EOL, $recoveryCodes).PHP_EOL) }}"
                        download="pebblework-recovery-codes.txt"
                    >Download as text</x-ds::button>
                </div>

                <form method="POST" action="{{ route('two-factor.finish') }}" x-data="{ saved: false }" class="mt-6">
                    @csrf
                    <x-ds::checkbox
                        name="saved"
                        value="1"
                        label="I have saved these codes"
                        x-model="saved"
                        :error="$errors->first('saved')"
                    />

                    <div class="mt-8 flex justify-end border-t border-divider pt-5">
                        <x-ds::button type="submit" x-bind:disabled="! saved">Finish</x-ds::button>
                    </div>
                </form>
            @endif
        </x-ds::panel>
    </main>
</x-layouts.base>
