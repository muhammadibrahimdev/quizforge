<x-app-layout>
    <div class="qf-container py-8 space-y-6">
        <h1 class="qf-h2">Your profile</h1>

        <div class="qf-card qf-card-pad">
            @include('profile.partials.update-profile-information-form')
        </div>
        <div class="qf-card qf-card-pad">
            @include('profile.partials.update-password-form')
        </div>
        <div class="qf-card qf-card-pad">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>