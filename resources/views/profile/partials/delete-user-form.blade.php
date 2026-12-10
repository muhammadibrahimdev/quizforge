<section x-data="{ open: @js($errors->userDeletion->isNotEmpty()) }">
    <h2 class="qf-h3">Delete account</h2>
    <p class="qf-muted text-sm mt-1">This permanently deletes your account, your quizzes and all student results. It can't be undone.</p>

    <button type="button" class="qf-btn qf-btn-danger mt-4" x-show="!open" @click="open = true">Delete my account</button>

    <form method="post" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4" x-show="open" x-cloak>
        @csrf
        @method('delete')

        <div>
            <x-input-label for="delete_password" value="Enter your password to confirm" />
            <x-text-input id="delete_password" name="password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->userDeletion->get('password')" />
        </div>

        <div class="qf-actions">
            <button class="qf-btn qf-btn-danger">Delete account</button>
            <button type="button" class="qf-btn qf-btn-ghost" @click="open = false">Cancel</button>
        </div>
    </form>
</section>