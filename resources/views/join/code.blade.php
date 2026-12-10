<x-guest-layout>
    <h1 class="qf-h2">Join a quiz</h1>
    <p class="qf-muted mt-1">Type the code your teacher shared.</p>

    <form method="POST" action="{{ route('join.goto') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="code" class="qf-label">Quiz code</label>
            <input id="code" name="code" type="text" maxlength="8" autocomplete="off" autocapitalize="characters"
                   autofocus required placeholder="Type your code" value="{{ old('code') }}" class="qf-input qf-join-input">
            <x-input-error :messages="$errors->get('code')" />
        </div>
        <button type="submit" class="qf-btn qf-btn-dark qf-btn-block">Continue</button>
    </form>
</x-guest-layout>