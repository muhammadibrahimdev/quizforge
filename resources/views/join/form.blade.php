<x-guest-layout>
    <h2 class="text-lg font-semibold mb-1">{{ $quiz->title }}</h2>
    <p class="text-sm text-gray-500 mb-4">{{ $quiz->duration_minutes }} minutes · {{ $quiz->questions()->count() }} questions</p>

    <form method="POST" action="{{ route('join.store', $quiz->join_code) }}">
        @csrf
        <div>
            <x-input-label for="student_name" value="Your name" />
            <x-text-input id="student_name" name="student_name" class="block mt-1 w-full" :value="old('student_name')" required autofocus />
            <x-input-error :messages="$errors->get('student_name')" class="mt-2" />
        </div>
        <div class="mt-4">
            <x-input-label for="roll_no" value="Roll number" />
            <x-text-input id="roll_no" name="roll_no" class="block mt-1 w-full" :value="old('roll_no')" required />
            <x-input-error :messages="$errors->get('roll_no')" class="mt-2" />
        </div>
        <div class="mt-6"><x-primary-button>Join quiz</x-primary-button></div>
    </form>
</x-guest-layout>