<x-app-layout>
    @php
        $hour = now()->hour;
        $hello = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    @endphp

    <div class="qf-container py-8 space-y-6">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="qf-h2">{{ $hello }}, {{ strtok(Auth::user()->name, ' ') }}</h1>
                <p class="qf-muted mt-1">
                    @if ($liveCount > 0)
                        {{ $liveCount }} {{ \Illuminate\Support\Str::plural('quiz', $liveCount) }} open right now.
                    @else
                        Nothing is running right now.
                    @endif
                </p>
            </div>
            <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary">New quiz</a>
        </section>

        <section class="qf-stats">
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $quizCount }}</div>
                <div class="qf-stat-label">Quizzes</div>
            </div>
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $liveCount }}</div>
                <div class="qf-stat-label">Open now</div>
            </div>
            <div class="qf-card qf-stat">
                <div class="qf-stat-num">{{ $studentCount }}</div>
                <div class="qf-stat-label">Student attempts</div>
            </div>
        </section>

        <section>
            <div class="flex items-center justify-between mb-3">
                <h2 class="qf-h3">Your quizzes</h2>
                @if ($quizCount > 0)
                    <a href="{{ route('quizzes.index') }}" class="qf-link text-sm">See all</a>
                @endif
            </div>

            @if ($recent->isEmpty())
                <div class="qf-card qf-card-pad text-center">
                    <h3 class="qf-h3">No quizzes yet</h3>
                    <p class="qf-muted mt-2">Describe a topic and let AI draft the questions, or add your own.</p>
                    <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary mt-5">Create your first quiz</a>
                </div>
            @else
                <div class="qf-card qf-list">
                    @foreach ($recent as $quiz)
                        <a href="{{ route('quizzes.show', $quiz) }}" class="qf-row">
                            <div class="qf-row-main">
                                <div class="font-bold qf-wrap">{{ $quiz->title }}</div>
                                <div class="text-sm qf-muted">
                                    {{ $quiz->questions_count }}
                                    {{ \Illuminate\Support\Str::plural('question', $quiz->questions_count) }},
                                    {{ $quiz->duration_minutes }} min
                                </div>
                            </div>
                            <div class="qf-row-side"><x-phase-badge :quiz="$quiz" /></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>