<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ $quiz->title }}</h2>
    </x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        @if ($quiz->status === 'published')
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <div class="flex justify-between items-center">
                    <h3 class="font-medium">Lobby ({{ $quiz->attempts->count() }} joined)</h3>
                    <a href="{{ route('quizzes.show', $quiz) }}" class="text-sm text-indigo-600">Refresh</a>
                </div>

                <ul class="mt-3 text-sm text-gray-700 grid grid-cols-1 sm:grid-cols-2 gap-1">
                    @forelse ($quiz->attempts as $a)
                        <li>{{ $a->student_name }} <span class="text-gray-400">({{ $a->roll_no }}) · {{ $a->status }} ·
                                {{ $a->violation_count }} violation(s)</span></li>
                    @empty
                        <li class="text-gray-500">Nobody has joined yet.</li>
                    @endforelse
                </ul>

                <div class="mt-4">
                    @if ($quiz->started_at)
                        <span class="text-green-700 text-sm">Started {{ $quiz->started_at->diffForHumans() }}</span>
                        <form method="POST" action="{{ route('quizzes.reset', $quiz) }}" class="inline">
                            @csrf
                            <button class="ms-3 text-sm text-yellow-700">Reset lobby</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('quizzes.start', $quiz) }}">
                            @csrf
                            <x-primary-button>Start quiz for everyone</x-primary-button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @error('publish')
            <div class="p-3 bg-red-100 text-red-800 rounded">{{ $message }}</div>
        @enderror

        <div class="bg-white p-6 shadow sm:rounded-lg">
            <p class="text-gray-600">{{ $quiz->description ?: 'No description.' }}</p>
            <p class="mt-2 text-sm text-gray-500">
                {{ $quiz->duration_minutes }} min · Policy: {{ $quiz->violation_policy }} · Status: {{ $quiz->status }}
            </p>
            <div class="mt-4 flex gap-4">
                <a href="{{ route('quizzes.edit', $quiz) }}" class="text-indigo-600">Edit</a>
                <a href="{{ route('quizzes.results', $quiz) }}" class="text-indigo-600">Results</a>

                @if ($quiz->status === 'draft')
                    <form method="POST" action="{{ route('quizzes.publish', $quiz) }}">
                        @csrf
                        <button class="text-green-700">Publish</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('quizzes.unpublish', $quiz) }}">
                        @csrf
                        <button class="text-yellow-700">Unpublish</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}"
                    onsubmit="return confirm('Delete this quiz?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-red-600">Delete</button>
                </form>
            </div>
        </div>

        @if ($quiz->status === 'published')
            @php $joinUrl = url('/join/' . $quiz->join_code); @endphp
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="font-medium">Share with students</h3>
                <div class="mt-4 flex flex-col sm:flex-row gap-6 items-start">
                    <div>{!! QrCode::size(180)->generate($joinUrl) !!}</div>
                    <div class="space-y-2">
                        <div class="text-sm text-gray-500">Join code</div>
                        <div class="text-3xl font-bold tracking-widest">{{ $quiz->join_code }}</div>
                        <div class="text-sm text-gray-500">Link</div>
                        <input readonly value="{{ $joinUrl }}" onclick="this.select()"
                            class="w-full border-gray-300 rounded-md text-sm">
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white p-6 shadow sm:rounded-lg">
            <div class="flex justify-between items-center">
                <h3 class="font-medium">Questions ({{ $quiz->questions->count() }})</h3>
                <a href="{{ route('quizzes.questions.create', $quiz) }}" class="text-indigo-600">+ Add question</a>
            </div>

            <div class="mt-4 divide-y">
                @forelse ($quiz->questions as $question)
                    <div class="py-3">
                        <div class="flex justify-between">
                            <div class="font-medium">{{ $loop->iteration }}. {{ $question->body }}
                                <span class="text-xs text-gray-500">({{ $question->type }}, {{ $question->marks }}
                                    marks)</span>
                            </div>
                            <div class="flex gap-3 text-sm">
                                <a href="{{ route('questions.edit', $question) }}" class="text-indigo-600">Edit</a>
                                <form method="POST" action="{{ route('questions.destroy', $question) }}"
                                    onsubmit="return confirm('Delete this question?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600">Delete</button>
                                </form>
                            </div>
                        </div>
                        @if ($question->type === 'short')
                            <p class="text-sm text-gray-600 mt-1">Model answer: {{ $question->model_answer }}</p>
                        @else
                            <ul class="text-sm mt-1">
                                @foreach ($question->options as $option)
                                    <li class="{{ $option->is_correct ? 'text-green-700 font-medium' : 'text-gray-600' }}">
                                        {{ $option->is_correct ? '✔' : '•' }} {{ $option->body }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <p class="text-gray-500 text-sm">No questions yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>