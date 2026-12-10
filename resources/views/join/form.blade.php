<x-guest-layout>
    <h1 class="qf-h2 qf-wrap">{{ $quiz->title }}</h1>
    <div class="qf-pills mt-3">
        <span class="qf-pill is-sm">{{ $quiz->duration_minutes }} minutes</span>
        <span class="qf-pill is-sm">{{ $quiz->questions()->count() }} questions</span>
    </div>

    <form method="POST" action="{{ route('join.store', $quiz->join_code) }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="student_name" value="Your name" />
            <x-text-input id="student_name" name="student_name" :value="old('student_name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('student_name')" />
        </div>
        <div>
            <x-input-label for="roll_no" value="Roll number" />
            <x-text-input id="roll_no" name="roll_no" :value="old('roll_no')" placeholder="e.g. BSE-24S-020" required autocomplete="off" />
            <x-input-error :messages="$errors->get('roll_no')" />
        </div>

        <p class="qf-hint">The quiz opens in fullscreen, and leaving the quiz screen is recorded.</p>

        <button type="submit" class="qf-btn qf-btn-primary qf-btn-block">Join quiz</button>
    </form>
</x-guest-layout>