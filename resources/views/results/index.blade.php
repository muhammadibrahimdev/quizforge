<x-app-layout>
    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $done = $attempts->whereIn('status', ['submitted', 'auto_submitted']);
        $pendingTotal = $attempts->sum('pending_count');
    @endphp

    <div class="qf-container py-8 space-y-6">
        <section>
            <a href="{{ route('quizzes.show', $quiz) }}" class="qf-link text-sm">Back to quiz</a>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                <div style="flex: 1 1 16rem; min-width: 0">
                    <h1 class="qf-h2">Results</h1>
                    <p class="qf-muted mt-1 qf-wrap">{{ $quiz->title }}</p>
                </div>
                <a href="{{ route('quizzes.export', $quiz) }}" class="qf-btn qf-btn-ghost qf-btn-sm">Download
                    results</a>
            </div>
        </section>

        <x-flash />

        @if ($pendingTotal > 0)
            <div class="qf-alert qf-alert-error" style="background: var(--qf-marigold-tint); color: #7A4F00">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>{{ $pendingTotal }} short {{ \Illuminate\Support\Str::plural('answer', $pendingTotal) }} still
                        waiting to be marked.</span>
                    <form method="POST" action="{{ route('quizzes.grade', $quiz) }}">
                        @csrf
                        <button class="qf-btn qf-btn-dark qf-btn-sm">Mark them with AI</button>
                    </form>
                </div>
            </div>
        @endif

        @php
            $published = $quiz->resultsPublished();
            $mode = $quiz->results_mode ?? 'score';
        @endphp
<section class="qf-card qf-card-pad">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div style="flex: 1 1 16rem">
            <h2 class="qf-h3">Share results with students</h2>
            @if ($published)
                <p class="qf-muted text-sm mt-1">
                    Published {{ $quiz->results_published_at->format('j M, g:i A') }}.
                    Students see {{ $quiz->results_mode === 'review' ? 'their score and answer review' : 'their score only' }}.
                </p>
            @else
                <p class="qf-muted text-sm mt-1">Until you publish, students see a message that results are coming.</p>
            @endif
        </div>
        <span class="qf-badge {{ $published ? 'qf-badge-running' : 'qf-badge-draft' }}">{{ $published ? 'Published' : 'Not published' }}</span>
    </div>

    @if (!$quiz->hasEnded())
        <p class="text-sm qf-muted mt-4">
            You can publish once the quiz has ended.
            <a href="{{ route('quizzes.show', $quiz) }}" class="qf-link">Go to the quiz</a> and press "End quiz now", or wait for the timer.
        </p>
    @else
        <form method="POST" action="{{ route('quizzes.results.publish', $quiz) }}" class="mt-4 space-y-4"
              @if ($pendingTotal > 0)
                  onsubmit="return confirm('{{ $pendingTotal }} short answers are not marked yet. Publish anyway? Students will see their score without them for now.')"
              @endif>
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="qf-choice">
                    <input type="radio" name="mode" value="score" @checked($mode === 'score')>
                    <div>
                        <div class="font-bold">Score only</div>
                        <div class="text-sm qf-muted">Students see their marks and percentage.</div>
                    </div>
                </label>
                <label class="qf-choice">
                    <input type="radio" name="mode" value="review" @checked($mode === 'review')>
                    <div>
                        <div class="font-bold">Score and review</div>
                        <div class="text-sm qf-muted">Students also see each question, their answer and the correct answer.</div>
                    </div>
                </label>
            </div>
            <div class="qf-actions">
                <button class="qf-btn qf-btn-primary">{{ $published ? 'Update what students see' : 'Publish results' }}</button>
            </div>
        </form>

        @if ($published)
            <form method="POST" action="{{ route('quizzes.results.hide', $quiz) }}" class="mt-3">
                @csrf
                <button class="qf-btn qf-btn-ghost qf-btn-sm">Hide results</button>
            </form>
        @endif
    @endif
</section>

        <section class="qf-stats">
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $done->count() }}</div>
                <div class="qf-stat-label">Submitted</div>
            </div>
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $done->count() ? $fmt($done->avg('score')) : '-' }}</div>
                <div class="qf-stat-label">Average (of {{ $fmt($totalMarks) }})</div>
            </div>
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $done->count() ? $fmt($done->max('score')) : '-' }}</div>
                <div class="qf-stat-label">Highest</div>
            </div>
        </section>

        @if ($attempts->isEmpty())
            <div class="qf-card qf-empty">
                <h2 class="qf-h3">No students yet</h2>
                <p class="qf-muted mt-2">Results appear here as students join and finish.</p>
            </div>
        @else
            <div class="qf-card qf-list">
                @foreach ($attempts as $a)
                    <a href="{{ route('results.show', $a) }}" class="qf-row">
                        <div class="qf-row-main">
                            <div class="font-bold qf-wrap">{{ $a->student_name }}</div>
                            <div class="text-sm qf-muted">{{ $a->roll_no }}</div>
                        </div>
                        <div class="qf-row-side">
                            @if ($a->score !== null)
                                <span class="font-bold">{{ $fmt($a->score) }} / {{ $fmt($totalMarks) }}</span>
                            @endif
                            <x-attempt-status :attempt="$a" />
                            @if ($a->pending_count > 0)
                                <span class="qf-badge qf-badge-lobby">{{ $a->pending_count }} to mark</span>
                            @endif
                            @if ($a->violation_count > 0)
                                <span class="qf-badge qf-badge-danger">{{ $a->violation_count }} {{ \Illuminate\Support\Str::plural('violation', $a->violation_count) }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>