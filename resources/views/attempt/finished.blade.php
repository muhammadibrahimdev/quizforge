<x-guest-layout>
    <div class="text-center">
        <h2 class="text-lg font-semibold">{{ $attempt->quiz->title }}</h2>
        <p class="mt-4 text-gray-700">
            @if ($attempt->status === 'auto_submitted')
                Your time ended and your quiz was submitted automatically.
            @else
                Your quiz has been submitted.
            @endif
        </p>
        <p class="mt-2 text-sm text-gray-500">{{ $attempt->student_name }} ({{ $attempt->roll_no }})</p>
    </div>
</x-guest-layout>