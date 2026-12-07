<x-guest-layout>
    <div class="text-center">
        <h2 class="text-lg font-semibold">{{ $attempt->quiz->title }}</h2>
        <p class="mt-4 text-gray-700">
            @if ($attempt->status === 'missed')
                This quiz ended before you started it.
            @elseif ($attempt->status === 'auto_submitted')
                Your quiz was submitted automatically (time ran out or the teacher ended the quiz).
            @else
                Your quiz has been submitted.
            @endif
        </p>
        <p class="mt-2 text-sm text-gray-500">{{ $attempt->student_name }} ({{ $attempt->roll_no }})</p>
    </div>
</x-guest-layout>