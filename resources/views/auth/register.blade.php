<x-guest-layout :wide="true">
    <h1 class="qf-h2">Create your teacher account</h1>
    <p class="qf-muted mt-1">Free, and it takes a minute. Students don't need an account.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="institution" value="Institution (optional)" />
                <x-text-input id="institution" name="institution" :value="old('institution')" autocomplete="organization" />
                <x-input-error :messages="$errors->get('institution')" />
            </div>
            <div>
                <x-input-label for="subject" value="Subject (optional)" />
                <x-text-input id="subject" name="subject" :value="old('subject')" />
                <x-input-error :messages="$errors->get('subject')" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="phone" value="Phone (optional)" />
                <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" autocomplete="tel" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="password" value="Password" />
                <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirm password" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <button type="submit" class="qf-btn qf-btn-primary qf-btn-block">Create account</button>

        <p class="text-sm text-center">Already have an account? <a class="qf-link" href="{{ route('login') }}">Log in</a></p>
    </form>
</x-guest-layout>