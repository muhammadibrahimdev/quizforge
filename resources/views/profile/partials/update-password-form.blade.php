<section>
    <h2 class="qf-h3">Change password</h2>
    <p class="qf-muted text-sm mt-1">Use a long password that you don't use anywhere else.</p>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-5">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="Current password" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="New password" />
            <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Confirm new password" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div class="qf-actions">
            <button class="qf-btn qf-btn-primary">Update password</button>
            @if (session('status') === 'password-updated')
                <span class="text-sm font-bold" style="color: #0F5F49" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)">Saved.</span>
            @endif
        </div>
    </form>
</section>