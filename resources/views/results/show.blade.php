<x-app-layout>
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $percent = $totalMarks > 0 ? round(($attempt->score ?? 0) / $totalMarks * 100) : 0;
        $typeLabels = ['mcq' => 'Multiple choice', 'true_false' => 'True or false', 'short' => 'Short answer'];
        $reasons = ['tab_hidden' => 'Switched tab', 'fullscreen_exit' => 'Left fullscreen', 'focus_lost' => 'Window lost focus'];
    @endphp

    <div class="qf-container py-8 space-y-6">
        <section>
            <a href="{{ route('quizzes.results', $quiz) }}" class="qf-link text-sm">All results</a>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="qf-h2 qf-wrap">{{ $attempt->student_name }}</h1>
                <x-attempt-status :attempt="$attempt" />
            </div>
            <p class="qf-muted mt-1">{{ $attempt->roll_no }}, {{ $quiz->title }} </p>
        </section>

        <x-flash /> 

    

        @if ($attempt->endedByViolation())
            <div class="qf-alert qf-alert-error">
                Submitted automatically: this student left the quiz screen more than allowed ({{ $attempt->violation_count }} counted). Their answers up to that point were marked.
            </div>
        @endif

       

        {{-- score --}}
        <section class="qf-card qf-card-pad flex flex-wrap items-center gap-x-10 gap-y-4">
            <div>
                <div class="qf-score">{{ $attempt->score !== null ? $fmt($attempt->score) : '-' }}</div>
                <div class="qf-muted mt-2">out of {{ $fmt($totalMarks) }}, {{ $percent }}%</div>
            </div>
            
            <div class="text-sm space-y-1">
                <div><span class="qf-muted">Violations counted:</span> <b>{{ $attempt->violation_count }}</b></div>
                <div><span class="qf-muted">Started:</span> <b>{{ $attempt->started_at?->format('g:i A') ?? 'Did not start' }}</b></div>
                <div><span class="qf-muted">Submitted:</span> <b>{{ $attempt->submitted_at?->format('g:i A') ?? 'Not yet' }}</b></div>
                
            </div>
            
        </section>

        {{-- answers --}}
        <section class="qf-card">
            <div class="p-5" style="border-bottom: 2px solid var(--qf-line)">
                <h2 class="qf-h3">Answers</h2>
            </div>

            @forelse ($attempt->attemptQuestions as $aq)
                @php
                    $q = $aq->question;
                    $ans = $answers->get($q->id);
                @endphp
                <article class="qf-q">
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
                                    <span class="qf-muted flex-none">Student</span>
                                    <span class="qf-wrap">{{ $q->type === 'short' ? $ans->text_answer : $ans->option?->body }}</span>
                                </div>
                                <div class="qf-opt is-correct">
                                    <span class="flex-none">{{ $q->type === 'short' ? 'Model answer' : 'Correct' }}</span>
                                    <span class="qf-wrap">{{ $q->type === 'short' ? $q->model_answer : $q->options->firstWhere('is_correct', true)?->body }}</span>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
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

                                @if ($ans->ai_feedback)
                                    <p class="text-sm qf-muted mt-2 qf-wrap">Note: {{ $ans->ai_feedback }}</p>
                                @endif

                                @if ($q->type === 'short')
                                    <form method="POST" action="{{ route('answers.override', $ans) }}" class="mt-3 flex flex-wrap items-center gap-2">
                                        @csrf
                                        <label class="text-sm font-bold" for="marks-{{ $ans->id }}">Change marks</label>
                                        <input id="marks-{{ $ans->id }}" type="number" name="marks" step="0.5" min="0" max="{{ $q->marks }}"
                                               value="{{ $ans->marks_awarded ?? 0 }}" class="qf-input" style="width: 6rem; padding: .4rem .6rem">
                                        <span class="text-sm qf-muted">of {{ $q->marks }}</span>
                                        <button class="qf-btn qf-btn-ghost qf-btn-sm">Save</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="qf-empty qf-muted">This student did not start the quiz.</div>
            @endforelse
        </section>

        {{-- violation log --}}
        <section class="qf-card">
            <div class="p-5" style="border-bottom: 2px solid var(--qf-line)">
                <h2 class="qf-h3">Violation log</h2>
            </div>
            @forelse ($attempt->violations as $v)
                <div class="qf-row">
                    <div class="qf-row-main">
                        <div class="font-bold">{{ $reasons[$v->reason] ?? 'Left the quiz screen' }}</div>
                        <div class="text-sm qf-muted">{{ $v->occurred_at?->format('g:i:s A') }}, away for {{ $v->duration_seconds }} {{ \Illuminate\Support\Str::plural('second', $v->duration_seconds) }}</div>
                    </div>
                    <div class="qf-row-side">
                        <span class="qf-badge {{ $v->severity === 'major' ? 'qf-badge-danger' : 'qf-badge-draft' }}">{{ $v->severity === 'major' ? 'Counted' : 'Short, not counted' }}</span>
                    </div>
                </div>
            @empty
                <div class="qf-empty qf-muted">No violations recorded.</div>
            @endforelse
        </section>
    </div>
</x-app-layout>