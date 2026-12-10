<x-guest-layout :wide="$showReview">
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $percent = $totalMarks > 0 ? round(($attempt->score ?? 0) / $totalMarks * 100) : 0;
        $reason = $attempt->endReason();
        $strict = $attempt->quiz->violation_policy === 'strict';

        $copy = [
            'submitted'     => ['Quiz submitted', 'Your answers were saved.'],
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
        $typeLabels = ['mcq' => 'Multiple choice', 'true_false' => 'True or false', 'short' => 'Short answer'];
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

    @if ($attempt->status !== 'missed')
        <div class="mt-6 pt-6 text-center" style="border-top: 2px solid var(--qf-line)">
            @if ($published)
                <div class="qf-score">{{ $fmt($attempt->score ?? 0) }}</div>
                <div class="qf-muted mt-2">out of {{ $fmt($totalMarks) }}, {{ $percent }}%</div>

                @if ($pendingCount > 0)
                    <p class="text-sm mt-3 qf-wrap" style="color: #7A4F00">
                        {{ $pendingCount }} short {{ \Illuminate\Support\Str::plural('answer', $pendingCount) }} still being marked.
                        Refresh this page later to see your final score.
                    </p>
                @endif
            @else
                <h2 class="qf-h3">Your result is coming</h2>
                <p class="qf-muted mt-2">Your marks{{ $attempt->quiz->results_mode === 'review' ? '' : '' }} and answer review will be available after your teacher publishes the results. This page updates by itself.</p>
            @endif
        </div>
    @endif

    @if ($showReview)
        <div class="mt-6 text-left">
            <h2 class="qf-h3 mb-2">Your answers</h2>
            @foreach ($attempt->attemptQuestions as $aq)
                @php
                    $q = $aq->question;
                    $ans = $answers->get($q->id);
                @endphp
                <article class="qf-q" style="padding-inline: 0">
                    <div class="flex gap-3">
                        <span class="qf-q-num">{{ $loop->iteration }}</span>
                        <div style="min-width: 0; flex: 1">
                            <p class="font-bold qf-wrap">{{ $q->body }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                <span class="qf-badge qf-badge-draft">{{ $typeLabels[$q->type] ?? $q->type }}</span>
                                <span class="qf-muted">{{ $q->marks }} {{ \Illuminate\Support\Str::plural('mark', $q->marks) }}</span>
                            </div>

                            @if (! $ans)
                                <div class="qf-opt mt-3"><span class="qf-muted">Not answered.</span></div>
                            @else
                                <div class="qf-opt mt-3">
                                    <span class="qf-muted flex-none">You</span>
                                    <span class="qf-wrap">{{ $q->type === 'short' ? $ans->text_answer : $ans->option?->body }}</span>
                                </div>
                                <div class="qf-opt is-correct">
                                    <span class="flex-none">{{ $q->type === 'short' ? 'Model answer' : 'Correct' }}</span>
                                    <span class="qf-wrap">{{ $q->type === 'short' ? $q->model_answer : $q->options->firstWhere('is_correct', true)?->body }}</span>
                                </div>

                                <div class="mt-3">
                                    @if ($ans->grading_status === 'pending')
                                        <span class="qf-badge qf-badge-lobby">Waiting to be marked</span>
                                    @elseif ($ans->marks_awarded >= $q->marks)
                                        <span class="qf-badge qf-badge-ok">Correct, {{ $fmt($ans->marks_awarded) }} of {{ $q->marks }}</span>
                                    @elseif ($ans->marks_awarded > 0)
                                        <span class="qf-badge qf-badge-lobby">Partly correct, {{ $fmt($ans->marks_awarded) }} of {{ $q->marks }}</span>
                                    @else
                                        <span class="qf-badge qf-badge-danger">Wrong, 0 of {{ $q->marks }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if (! $published && $attempt->status !== 'missed')
        <script>
            (function () {
                const url = @json(route('attempt.result-status', $attempt));
                let tries = 0;
                const timer = setInterval(async () => {
                    if (++tries > 180) { clearInterval(timer); return; }
                    try {
                        const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!r.ok) return;
                        const d = await r.json();
                        if (d.published) { clearInterval(timer); location.reload(); }
                    } catch (e) { /* try again */ }
                }, 20000);
            })();
        </script>
    @endif
</x-guest-layout>