@php $user = auth()->user(); @endphp

<section>
    <h2 class="qf-h3">Profile details</h2>
    <p class="qf-muted text-sm mt-1">Your name and email address.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="qf-alert qf-alert-error">
                Your email address is not verified.
                <button form="send-verification" class="qf-link">Send the verification email again</button>
            </div>
            @if (session('status') === 'verification-link-sent')
                <div class="qf-alert qf-alert-success">A new verification link was sent to your email address.</div>
            @endif
        @endif

        <div class="qf-actions">
            <button class="qf-btn qf-btn-primary">Save changes</button>
            @if (session('status') === 'profile-updated')
                <span class="text-sm font-bold" style="color: #0F5F49" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)">Saved.</span>
            @endif
        </div>
    </form>
</section>