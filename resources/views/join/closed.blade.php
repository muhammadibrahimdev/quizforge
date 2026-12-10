<x-guest-layout>
    <div class="text-center">
        <div class="qf-result-icon is-quiet" aria-hidden="true">-</div>
        <h1 class="qf-h2 qf-wrap">{{ $quiz->title }}</h1>
        <p class="mt-3 font-bold">
            @if ($reason === 'ended')
                This quiz has ended.
            @else
                This quiz has already started and is closed to new students.
            @endif
        </p>
        <p class="qf-muted mt-2">Ask your teacher if you think this is a mistake.</p>
    </div>
</x-guest-layout>