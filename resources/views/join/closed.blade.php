<x-guest-layout>
    <div class="text-center">
        <h2 class="text-lg font-semibold">{{ $quiz->title }}</h2>
        <p class="mt-4 text-gray-700">
            @if ($reason === 'ended')
                This quiz has ended.
            @else
                This quiz has already started and is closed to new students.
            @endif
        </p>
        <p class="mt-2 text-sm text-gray-500">Ask your teacher if you think this is a mistake.</p>
    </div>
</x-guest-layout>