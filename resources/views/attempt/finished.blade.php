<x-guest-layout>
    @php
        $reason = $attempt->endReason();
        $strict = $attempt->quiz->violation_policy === 'strict';

        $copy = [
            'submitted'     => ['Quiz submitted', 'Your answers were saved. Your teacher will share your result.'],
            'violation'     => [
                'Quiz submitted automatically',
                $strict
                    ? 'You left the quiz screen, and this quiz submits right away when that happens. Your answers up to that point were saved. Your teacher can see the details.'
                    : 'You left the quiz screen again after the warning, so the quiz was submitted automatically. Your answers up to that point were saved. Your teacher can see the details.',
            ],
            'teacher_ended' => ['Quiz ended by your teacher', 'Your answers up to that point were saved.'],
            'time_up'       => ['Time is up', 'Your quiz was submitted automatically and your answers were saved.'],
            'missed'        => ['You did not start this quiz', 'The quiz ended before you opened it. Ask your teacher if you think this is a mistake.'],
        ];

        [$title, $text] = $copy[$reason];
        $iconClass = $reason === 'violation' ? 'is-warn' : ($reason === 'missed' ? 'is-quiet' : '');
        $icon = $reason === 'violation' ? '!' : ($reason === 'missed' ? '-' : '✓');
    @endphp

    <div class="text-center">
        <div class="qf-result-icon {{ $iconClass }}" aria-hidden="true">{{ $icon }}</div>
        <h1 class="qf-h2">{{ $title }}</h1>
        <p class="qf-muted mt-3">{{ $text }}</p>

        <div class="qf-opt mt-6" style="justify-content: center">
            <span class="qf-wrap font-bold">{{ $attempt->student_name }}, {{ $attempt->roll_no }}</span>
        </div>
        <p class="text-sm qf-muted mt-3 qf-wrap">{{ $attempt->quiz->title }}</p>
    </div>
</x-guest-layout>