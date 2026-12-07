<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">{{ $attempt->student_name }} ({{ $attempt->roll_no }})</h2>
            <a href="{{ route('quizzes.results', $quiz) }}" class="text-sm text-indigo-600">Back to results</a>
        </div>
    </x-slot>
    @if (session('status'))
        <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
    @endif
    @error('marks')
        <div class="p-3 bg-red-100 text-red-800 rounded">{{ $message }}</div>
    @enderror
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">

        <div class="bg-white p-6 shadow sm:rounded-lg">
            <p>Status: <b>{{ str_replace('_', ' ', $attempt->status) }}</b></p>
            <p>Score:
                <b>{{ $attempt->score !== null ? rtrim(rtrim(number_format($attempt->score, 2), '0'), '.') : '-' }} /
                    {{ $totalMarks }}</b>
            </p>
            <p>Violations counted: <b>{{ $attempt->violation_count }}</b></p>
        </div>

        <div class="bg-white p-6 shadow sm:rounded-lg">
            <h3 class="font-medium mb-3">Answers</h3>
            <div class="divide-y">
                @foreach ($attempt->attemptQuestions as $aq)
                    @php
                        $q = $aq->question;
                        $ans = $answers->get($q->id);
                    @endphp
                    <div class="py-3 text-sm">
                        <div class="font-medium">{{ $loop->iteration }}. {{ $q->body }}
                            <span class="text-xs text-gray-500">({{ $q->type }}, {{ $q->marks }} marks)</span>
                        </div>

                        @if (!$ans)
                            <p class="text-gray-500">Not answered.</p>
                        @else
                            @if ($q->type === 'short')
                                <p>Student: {{ $ans->text_answer }}</p>
                                <p class="text-gray-500">Model answer: {{ $q->model_answer }}</p>
                            @else
                                <p>Student: {{ $ans->option?->body }}</p>
                                <p class="text-gray-500">Correct: {{ $q->options->firstWhere('is_correct', true)?->body }}</p>
                            @endif

                            <p class="mt-1">
                                @if ($ans->grading_status === 'pending')
                                    <span class="text-yellow-700">Pending check</span>
                                @elseif ($ans->marks_awarded >= $q->marks)
                                    <span class="text-green-700">Correct,
                                        {{ rtrim(rtrim(number_format($ans->marks_awarded, 2), '0'), '.') }} marks</span>
                                @elseif ($ans->marks_awarded > 0)
                                    <span class="text-yellow-700">Partly correct,
                                        {{ rtrim(rtrim(number_format($ans->marks_awarded, 2), '0'), '.') }} of {{ $q->marks }}
                                        marks</span>
                                @else
                                    <span class="text-red-700">Wrong, 0 marks</span>
                                @endif
                            </p>
                            @if ($ans->ai_feedback)
                                <p class="text-xs text-gray-500">AI note: {{ $ans->ai_feedback }}</p>
                            @endif
                            @if ($q->type === 'short')
                                <form method="POST" action="{{ route('answers.override', $ans) }}"
                                    class="mt-1 flex items-center gap-2">
                                    @csrf
                                    <input type="number" name="marks" step="0.5" min="0" max="{{ $q->marks }}"
                                        value="{{ $ans->marks_awarded ?? 0 }}" class="w-20 border-gray-300 rounded-md text-sm py-1">
                                    <span class="text-xs text-gray-500">of {{ $q->marks }}</span>
                                    <button class="text-xs text-indigo-600">Set marks</button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white p-6 shadow sm:rounded-lg">
            <h3 class="font-medium mb-3">Violation log</h3>
            @forelse ($attempt->violations as $v)
                <p class="text-sm text-gray-700">
                    {{ $v->occurred_at?->format('g:i:s A') }} · {{ str_replace('_', ' ', $v->reason) }} ·
                    {{ $v->duration_seconds }}s away · <b>{{ $v->severity }}</b>
                </p>
            @empty
                <p class="text-sm text-gray-500">No violations.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>