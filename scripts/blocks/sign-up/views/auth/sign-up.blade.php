{{--
    Sign up, and the "check your inbox" panel Laravel's email verification
    notice shows the new account: $sentTo is its address.
--}}
<x-layouts.base :title="isset($sentTo) ? 'Check your inbox' : 'Create your account'">
    <div class="flex min-h-dvh flex-col items-center px-4 py-10 sm:py-16">
        <header class="mb-8 flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-control bg-surface-inverse text-on-inverse">
                <x-ds::icon name="cube-transparent" size="5" />
            </span>
            <span class="text-title text-fg">Pebblework</span>
        </header>

        <main class="w-full max-w-md">
            <x-ds::panel body="plain">
                @isset($sentTo)
                    <span class="flex size-10 items-center justify-center rounded-control bg-success-tint text-on-success-tint">
                        <x-ds::icon name="envelope" size="5" />
                    </span>
                    <h1 class="mt-4 text-heading text-fg">Check your inbox</h1>
                    <p class="mt-1 text-body text-fg-muted">
                        We sent a link to <strong class="font-medium text-fg">{{ $sentTo }}</strong>.
                        Open it to finish creating your account. It works for 60 minutes.
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <x-ds::alert tone="success" class="mt-5">We sent a new link. The one before it no longer works.</x-ds::alert>
                    @endif

                    <form method="POST" action="{{ route('verification.send') }}" class="mt-6 border-t border-divider pt-5">
                        @csrf
                        <p class="text-body text-fg-muted">Nothing there? Check your spam folder first.</p>
                        <x-ds::button type="submit" variant="secondary" size="sm" class="mt-3">Send the link again</x-ds::button>
                    </form>
                @else
                    <h1 class="text-heading text-fg">Create your account</h1>
                    <p class="mt-1 text-body text-fg-muted">Free for teams of up to five. No card needed.</p>

                    @if ($errors->count() > 1)
                        <x-ds::alert tone="danger" title="Check {{ $errors->count() }} things before we can create your account" class="mt-5" tabindex="-1" autofocus>
                            <ul class="mt-1 list-disc ps-4">
                                @foreach (['name', 'email', 'password', 'terms'] as $field)
                                    @error($field)
                                        <li>
                                            <a href="#{{ $field }}" class="rounded-chip underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">{{ $message }}</a>
                                        </li>
                                    @enderror
                                @endforeach
                            </ul>
                        </x-ds::alert>
                    @endif

                    <form method="POST" action="{{ route('sign-up.store') }}" class="mt-6 flex flex-col gap-5" novalidate>
                        @csrf
                        <x-ds::input
                            id="name"
                            name="name"
                            label="Full name"
                            autocomplete="name"
                            required
                            :value="old('name')"
                            :error="$errors->first('name')"
                        />
                        <x-ds::input
                            id="email"
                            type="email"
                            name="email"
                            label="Work email"
                            autocomplete="email"
                            required
                            :value="old('email')"
                            :error="$errors->first('email')"
                        />
                        <div class="flex flex-col gap-2">
                            <x-ds::input
                                id="password"
                                type="password"
                                name="password"
                                label="Password"
                                autocomplete="new-password"
                                help="At least 8 characters. A short sentence is easy to remember."
                                required
                                :reveal="true"
                                :error="$errors->first('password')"
                            />
                            <x-ds::password-strength for="password" />
                        </div>
                        <x-ds::checkbox
                            id="terms"
                            name="terms"
                            value="1"
                            label="I agree to the terms of service and the privacy policy"
                            help="Both are linked at the foot of this page."
                            :checked="(bool) old('terms')"
                            :error="$errors->first('terms')"
                        />
                        <x-ds::button type="submit" class="w-full">Create account</x-ds::button>
                    </form>

                    <div class="mt-6 flex flex-col gap-2 border-t border-divider pt-5">
                        <p class="text-center text-meta text-fg-muted">Or continue with</p>
                        <x-ds::button variant="secondary" class="w-full" :href="route('oauth.redirect', 'harbor')">Harbor ID</x-ds::button>
                        <x-ds::button variant="secondary" class="w-full" :href="route('oauth.redirect', 'quayside')">Quayside</x-ds::button>
                    </div>

                    <p class="mt-6 text-body text-fg-muted">
                        Already have an account?
                        <x-ds::button variant="ghost" size="sm" :href="route('sign-in')">Sign in</x-ds::button>
                    </p>
                @endisset
            </x-ds::panel>
        </main>

        <footer class="mt-8">
            <nav aria-label="Legal" class="flex gap-1">
                <x-ds::button variant="ghost" size="sm" :href="route('terms')">Terms of service</x-ds::button>
                <x-ds::button variant="ghost" size="sm" :href="route('privacy')">Privacy policy</x-ds::button>
            </nav>
        </footer>
    </div>
</x-layouts.base>
