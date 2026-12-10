<x-guest-layout>
    <h1 class="qf-h2">Welcome back</h1>
    <p class="qf-muted mt-1">Log in to manage your quizzes.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label class="flex items-center gap-3">
            <input id="remember_me" type="checkbox" name="remember" class="qf-check">
            <span class="font-bold text-sm">Keep me logged in</span>
        </label>

        <button type="submit" class="qf-btn qf-btn-primary qf-btn-block">Log in</button>

        <div class="flex flex-wrap justify-between gap-2 text-sm">
            @if (Route::has('password.request'))
                <a class="qf-link" href="{{ route('password.request') }}">Forgot your password?</a>
            @endif
            <a class="qf-link" href="{{ route('register') }}">Create an account</a>
        </div>
    </form>
</x-guest-layout>