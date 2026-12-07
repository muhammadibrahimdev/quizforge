<x-app-layout>
    <div class="qf-container py-8 space-y-6">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="qf-h2">My quizzes</h1>
                <p class="qf-muted mt-1">Open a quiz to edit questions, share it, or read results.</p>
            </div>
            <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary">New quiz</a>
        </section>

        <x-flash />

        @if ($quizzes->isEmpty())
            <div class="qf-card qf-empty">
                <h2 class="qf-h3">No quizzes yet</h2>
                <p class="qf-muted mt-2">Describe a topic and let AI draft the questions, or add your own.</p>
                <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary mt-5">Create your first quiz</a>
            </div>
        @else
            <div class="qf-card qf-list">
                @foreach ($quizzes as $quiz)
                    <a href="{{ route('quizzes.show', $quiz) }}" class="qf-row">
                        <div class="qf-row-main">
                            <div class="font-bold qf-wrap">{{ $quiz->title }}</div>
                            <div class="text-sm qf-muted">
                                {{ $quiz->questions_count }} {{ \Illuminate\Support\Str::plural('question', $quiz->questions_count) }},
                                {{ $quiz->duration_minutes }} min,
                                {{ $quiz->attempts_count }} {{ \Illuminate\Support\Str::plural('student', $quiz->attempts_count) }}
                            </div>
                        </div>
                        <div class="qf-row-side"><x-phase-badge :quiz="$quiz" /></div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>