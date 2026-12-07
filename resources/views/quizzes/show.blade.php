<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ $quiz->title }}</h2>
    </x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">

        @if (session('status'))
            <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        @error('publish')
            <div class="p-3 bg-red-100 text-red-800 rounded">{{ $message }}</div>
        @enderror

        {{-- Quiz info and actions --}}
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
            {{-- Share with students --}}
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

            
{{-- Live lobby --}}
@php $phase = $quiz->phase(); @endphp
<div class="bg-white p-6 shadow sm:rounded-lg" x-data="liveLobby(@js(route('quizzes.live', $quiz)), @js($phase))">
    <div class="flex justify-between items-center">
        <h3 class="font-medium">Live lobby</h3>
        <span class="text-xs text-gray-500">updates every 4 seconds</span>
    </div>

    <p class="mt-2 text-sm text-gray-600">
        <span x-text="counts.waiting"></span> waiting ·
        <span x-text="counts.attempting"></span> attempting ·
        <span x-text="counts.disconnected"></span> disconnected ·
        <span x-text="counts.done"></span> submitted
    </p>

    <div class="mt-3 overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="text-left text-gray-500">
                <tr>
                    <th class="py-1 pe-4">Student</th>
                    <th class="py-1 pe-4">Roll no</th>
                    <th class="py-1 pe-4">Status</th>
                    <th class="py-1 pe-4">Progress</th>
                    <th class="py-1 pe-4">Violations</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="a in attempts" :key="a.id">
                    <tr class="border-t">
                        <td class="py-1 pe-4" x-text="a.name"></td>
                        <td class="py-1 pe-4" x-text="a.roll"></td>
                        <td class="py-1 pe-4" :class="a.status === 'in_progress' && !a.connected ? 'text-amber-600 font-medium' : ''" x-text="label(a)"></td>
                        <td class="py-1 pe-4" x-text="a.answered + ' / ' + total"></td>
                        <td class="py-1 pe-4" :class="a.violations > 0 ? 'text-red-600 font-medium' : ''" x-text="a.violations"></td>
                        <td class="py-1"><a :href="a.url" class="text-indigo-600">Details</a></td>
                    </tr>
                </template>
                <tr x-show="attempts.length === 0">
                    <td colspan="6" class="py-3 text-gray-500">Nobody has joined yet.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        @if ($phase === 'lobby')
            <form method="POST" action="{{ route('quizzes.start', $quiz) }}">
                @csrf
                <x-primary-button>Start quiz for everyone</x-primary-button>
            </form>
        @elseif ($phase === 'running')
            <span class="text-green-700 text-sm">
                Started at {{ $quiz->started_at->format('g:i A') }}.
                New students can join until {{ $quiz->joinClosesAt()->format('g:i A') }}.
            </span>
            <form method="POST" action="{{ route('quizzes.end', $quiz) }}"
                  onsubmit="return confirm('End the quiz now? Everyone still attempting will be submitted.')">
                @csrf
                <button class="px-3 py-1.5 bg-red-600 text-white rounded-md text-sm">End quiz now</button>
            </form>
        @else
            <span class="text-gray-600 text-sm">
                Quiz ended at {{ ($quiz->ended_at ?? $quiz->endsAt())->format('g:i A') }}. The join link is closed.
            </span>
        @endif

        @if ($phase !== 'lobby')
            <form method="POST" action="{{ route('quizzes.reset', $quiz) }}"
                  onsubmit="return confirm('Start over? This deletes ALL student attempts and results for this quiz.')">
                @csrf
                <button class="text-sm text-yellow-700 underline">Start over (deletes results)</button>
            </form>
        @endif
    </div>
</div>

<script>
    function liveLobby(url, phase) {
        return {
            attempts: [],
            total: 0,
            phase,

            get counts() {
                const live = this.attempts.filter(a => a.status === 'in_progress');
                return {
                    waiting: this.attempts.filter(a => a.status === 'joined').length,
                    attempting: live.filter(a => a.connected).length,
                    disconnected: live.filter(a => !a.connected).length,
                    done: this.attempts.filter(a => ['submitted', 'auto_submitted'].includes(a.status)).length,
                };
            },

            label(a) {
                if (a.status === 'in_progress' && !a.connected) return 'Disconnected';
                return { joined: 'Waiting', in_progress: 'Attempting', submitted: 'Submitted', auto_submitted: 'Auto-submitted', missed: 'Did not start' }[a.status] || a.status;
            },

            init() {
                this.load();
                setInterval(() => this.load(), 4000);
            },

            async load() {
                try {
                    const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!r.ok) return;
                    const d = await r.json();
                    this.attempts = d.attempts;
                    this.total = d.total;
                    if (d.phase !== this.phase) location.reload(); // quiz ended on its own: refresh the buttons
                } catch (e) { /* try again next time */ }
            },
        };
    }
</script>
        @endif

        @if ($quiz->status === 'draft')
            {{-- Generate questions with AI --}}
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="font-medium">Generate questions with AI</h3>
                <p class="text-sm text-gray-500">Describe the topic, or paste your paper pattern. Generated questions are
                    added to this quiz and you can edit or delete them.</p>

                @error('ai')
                    <div class="mt-3 p-3 bg-red-100 text-red-800 rounded text-sm">{{ $message }}</div>
                @enderror

                <form method="POST" action="{{ route('quizzes.generate', $quiz) }}" class="mt-4 space-y-3"
                    x-data="{ loading: false }" @submit="loading = true">
                    @csrf

                    <div>
                        <textarea name="instructions" rows="4" required
                            placeholder="Example: Chapter 3 on SDLC models. Include waterfall, agile and spiral."
                            class="block w-full border-gray-300 rounded-md shadow-sm">{{ old('instructions') }}</textarea>
                        <x-input-error :messages="$errors->get('instructions')" class="mt-1" />
                    </div>

                    <div class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="text-sm text-gray-600">Questions (max 30)</label>
                            <input type="number" name="count" min="1" max="30" value="{{ old('count', 10) }}"
                                class="block mt-1 w-28 border-gray-300 rounded-md shadow-sm">
                            <x-input-error :messages="$errors->get('count')" class="mt-1" />
                        </div>
                        <div>
                            <label class="text-sm text-gray-600">Difficulty</label>
                            <select name="difficulty" class="block mt-1 border-gray-300 rounded-md shadow-sm">
                                @foreach (['easy', 'medium', 'hard'] as $d)
                                    <option value="{{ $d }}" @selected(old('difficulty', 'medium') === $d)>
                                        {{ ucfirst($d) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="text-sm">
                            <label class="me-3"><input type="checkbox" name="types[]" value="mcq"
                                    @checked(in_array('mcq', old('types', ['mcq'])))> MCQ</label>
                            <label class="me-3"><input type="checkbox" name="types[]" value="true_false"
                                    @checked(in_array('true_false', old('types', [])))> True/False</label>
                            <label><input type="checkbox" name="types[]" value="short"
                                    @checked(in_array('short', old('types', [])))> Short answer</label>
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('types')" class="mt-1" />

                    <button type="submit" :disabled="loading"
                        class="px-4 py-2 bg-gray-800 text-white rounded-md disabled:opacity-50">
                        <span x-show="!loading">Generate questions</span>
                        <span x-show="loading" x-cloak>Generating... 30 questions can take 1 to 2 minutes</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- Questions --}}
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