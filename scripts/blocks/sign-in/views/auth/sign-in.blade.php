{{--
    Both steps of signing in with an emailed code. The controller passes
    $email (masked) once a code has been sent, and $resendIn, the seconds
    before another may be asked for. $locked is true after too many wrong codes.
--}}
<x-layouts.base :title="isset($email) ? 'Enter your code' : 'Sign in'">
    <div class="flex min-h-dvh flex-col items-center px-4 py-10 sm:py-16">
        <header class="mb-8 flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-control bg-surface-inverse text-on-inverse">
                <x-ds::icon name="cube-transparent" size="5" />
            </span>
            <span class="text-title text-fg">Pebblework</span>
        </header>

        <main class="w-full max-w-sm">
            <x-ds::panel body="plain">
                @isset($email)
                    <h1 class="text-heading text-fg">Check your email</h1>
                    <p class="mt-1 text-body text-fg-muted">
                        We sent a six-digit code to <strong class="font-medium text-fg">{{ $email }}</strong>.
                        It works for 10 minutes.
                    </p>

                    @if ($locked ?? false)
                        <x-ds::alert tone="danger" title="Too many attempts" class="mt-5">
                            For your security, codes for this address are paused for 15 minutes.
                        </x-ds::alert>
                    @endif

                    <form method="POST" action="{{ route('sign-in.verify') }}" class="mt-6 flex flex-col gap-5">
                        @csrf
                        <x-ds::otp-input
                            name="code"
                            label="Code"
                            :error="$errors->first('code')"
                            :disabled="$locked ?? false"
                            :autofocus="! ($locked ?? false)"
                            @complete="$el.form.requestSubmit()"
                        />
                        <x-ds::button type="submit" class="w-full" :disabled="$locked ?? false">Verify</x-ds::button>
                    </form>

                    <x-ds::divider class="mt-6 mb-5" />

                    <form method="POST" action="{{ route('sign-in.resend') }}">
                        @csrf
                        <x-ds::button type="submit" variant="secondary" size="sm" :disabled="$resendIn > 0" aria-describedby="resend-wait">
                            Send a new code
                        </x-ds::button>
                        <p id="resend-wait" class="mt-2 text-meta text-fg-muted">
                            @if ($resendIn > 0)
                                Didn't arrive? You can ask for another in {{ \Carbon\CarbonInterval::seconds($resendIn)->cascade()->forHumans() }}.
                            @else
                                Didn't arrive? Check your spam folder, or ask for another.
                            @endif
                        </p>
                    </form>

                    <p class="mt-4 text-meta">
                        <x-ds::link :href="route('sign-in')" variant="muted">Use a different email</x-ds::link>
                    </p>
                @else
                    <h1 class="text-heading text-fg">Sign in to Pebblework</h1>
                    <p class="mt-1 text-body text-fg-muted">We'll email you a code. There's no password to remember.</p>

                    <form method="POST" action="{{ route('sign-in.send') }}" class="mt-6 flex flex-col gap-5" novalidate>
                        @csrf
                        <x-ds::input
                            type="email"
                            name="email"
                            label="Email address"
                            autocomplete="email"
                            required
                            autofocus
                            :value="old('email')"
                            :error="$errors->first('email')"
                        />
                        <x-ds::button type="submit" class="w-full">Continue</x-ds::button>
                    </form>

                    <x-ds::divider class="mt-6 mb-5" />

                    <p class="text-body text-fg-muted">
                        New to Pebblework?
                        <x-ds::link :href="route('sign-up')">Create an account</x-ds::link>
                    </p>
                @endisset
            </x-ds::panel>
        </main>

        <footer class="mt-8">
            <nav aria-label="Legal" class="flex gap-4">
                <x-ds::link :href="route('terms')" variant="muted" size="sm">Terms</x-ds::link>
                <x-ds::link :href="route('privacy')" variant="muted" size="sm">Privacy</x-ds::link>
            </nav>
        </footer>
    </div>
</x-layouts.base>
