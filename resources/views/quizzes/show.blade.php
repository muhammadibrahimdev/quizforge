<x-app-layout>
    @php
        $phase = $quiz->phase();
        $published = $quiz->status === 'published';
        $joinUrl = $published ? url('/join/' . $quiz->join_code) : null;
        $aiOpen = $quiz->questions->isEmpty() || $errors->hasAny(['instructions', 'count', 'types', 'difficulty']);
        $typeLabels = ['mcq' => 'Multiple choice', 'true_false' => 'True or false', 'short' => 'Short answer'];
    @endphp

    <div class="qf-container py-8 space-y-6" x-data="{ tab: @js($published ? 'live' : 'questions') }">

        {{-- header --}}
        <section>
            <a href="{{ route('quizzes.index') }}" class="qf-link text-sm">My quizzes</a>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div style="flex: 1 1 18rem; min-width: 0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="qf-h2 qf-wrap">{{ $quiz->title }}</h1>
                        <x-phase-badge :quiz="$quiz" />
                    </div>
                    <p class="qf-muted mt-2">
                        {{ $quiz->questions->count() }} {{ \Illuminate\Support\Str::plural('question', $quiz->questions->count()) }},
                        {{ $quiz->duration_minutes }} min,
                        {{ $quiz->violation_policy === 'strict' ? 'strict mode' : 'warn once' }}
                    </p>
                    @if ($quiz->description)
                        <p class="mt-2 qf-wrap" style="max-width: 40rem">{{ $quiz->description }}</p>
                    @endif
                </div>

                <div class="qf-actions">
                    <a href="{{ route('quizzes.edit', $quiz) }}" class="qf-btn qf-btn-ghost qf-btn-sm">Edit details</a>
                    <a href="{{ route('quizzes.results', $quiz) }}" class="qf-btn qf-btn-ghost qf-btn-sm">Results</a>

                    @if ($published)
                        <form method="POST" action="{{ route('quizzes.unpublish', $quiz) }}">
                            @csrf
                            <button class="qf-btn qf-btn-ghost qf-btn-sm">Unpublish</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('quizzes.publish', $quiz) }}">
                            @csrf
                            <button class="qf-btn qf-btn-primary qf-btn-sm">Publish quiz</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}"
                          onsubmit="return confirm('Delete this quiz and all its results?')">
                        @csrf
                        @method('DELETE')
                        <button class="qf-btn qf-btn-danger qf-btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        </section>

        <x-flash />

        {{-- tabs --}}
        <div class="qf-tabs" role="tablist">
            <button type="button" role="tab" class="qf-tab" :class="tab === 'questions' ? 'is-active' : ''"
                    :aria-selected="tab === 'questions'" @click="tab = 'questions'">
                Questions ({{ $quiz->questions->count() }})
            </button>
            @if ($published)
                <button type="button" role="tab" class="qf-tab" :class="tab === 'live' ? 'is-active' : ''"
                        :aria-selected="tab === 'live'" @click="tab = 'live'">
                    Share and live
                </button>
            @endif
        </div>

        {{-- ============ Share and live ============ --}}
        @if ($published)
            <div x-show="tab === 'live'" x-cloak class="space-y-6">

                <section class="qf-card qf-card-pad">
                    <h2 class="qf-h3">Share with students</h2>

                    @if ($phase === 'ended')
                        <p class="qf-muted mt-2">This quiz has ended and its link is closed. Use "Start over" below to run it again.</p>
                    @else
                        <div class="qf-share mt-5">
                            <div class="space-y-5">
                                <div>
                                    <div class="qf-label">Quiz code</div>
                                    <div class="qf-code qf-code-lg">
                                        @foreach (str_split($quiz->join_code) as $char)
                                            <span class="qf-code-tile">{{ $char }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <label class="qf-label" for="join-link">Link</label>
                                    <div class="qf-copy" x-data="{ copied: false }">
                                        <input id="join-link" readonly value="{{ $joinUrl }}" onclick="this.select()" class="qf-input">
                                        <button type="button" class="qf-btn qf-btn-dark"
                                                @click="navigator.clipboard.writeText(@js($joinUrl)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                                                x-text="copied ? 'Copied' : 'Copy'"></button>
                                    </div>
                                </div>
                            </div>
                            <div class="qf-qr">{!! QrCode::size(170)->generate($joinUrl) !!}</div>
                        </div>
                    @endif
                </section>

                <section class="qf-card" x-data="liveLobby(@js(route('quizzes.live', $quiz)), @js($phase))">
                    <div class="p-5" style="border-bottom: 2px solid var(--qf-line)">
                        <h2 class="qf-h3">Live view</h2>
                        <p class="text-sm qf-muted mt-1">
                            <span x-text="counts.waiting"></span> waiting,
                            <span x-text="counts.attempting"></span> attempting,
                            <span x-text="counts.disconnected"></span> disconnected,
                            <span x-text="counts.done"></span> submitted. Updates every 4 seconds.
                        </p>
                    </div>

                    <div>
                        <template x-for="a in attempts" :key="a.id">
                            <div class="qf-row" style="border-top: 2px solid var(--qf-line)">
                                <div class="qf-row-main">
                                    <div class="font-bold qf-wrap" x-text="a.name"></div>
                                    <div class="text-sm qf-muted" x-text="a.roll"></div>
                                    <div class="qf-meter mt-2" x-show="a.status === 'in_progress'"><i :style="'width:' + pct(a) + '%'"></i></div>
                                </div>
                                <div class="qf-row-side">
                                    <span class="text-sm qf-muted" x-show="a.status === 'in_progress'" x-text="a.answered + ' of ' + total"></span>
                                    <span class="qf-badge" :class="badge(a)" x-text="label(a)"></span>
                                    <span class="qf-badge qf-badge-danger" x-show="a.violations > 0"
                                          x-text="a.violations + (a.violations === 1 ? ' violation' : ' violations')"></span>
                                    <a :href="a.url" class="qf-link text-sm">Details</a>
                                </div>
                            </div>
                        </template>
                        <p x-show="attempts.length === 0" class="qf-empty qf-muted" style="border-top: 2px solid var(--qf-line)">
                            Nobody has joined yet. Share the code above.
                        </p>
                    </div>

                    <div class="p-5 qf-actions" style="border-top: 2px solid var(--qf-line)">
                        @if ($phase === 'lobby')
                            <form method="POST" action="{{ route('quizzes.start', $quiz) }}">
                                @csrf
                                <button class="qf-btn qf-btn-primary">Start quiz for everyone</button>
                            </form>
                        @elseif ($phase === 'running')
                            <span class="text-sm font-bold" style="color: #0F5F49">
                                Started at {{ $quiz->started_at->format('g:i A') }}.
                                @if ($quiz->isJoinable())
                                    New students can join until {{ $quiz->joinClosesAt()->format('g:i A') }}.
                                @else
                                    Late joining is closed.
                                @endif
                            </span>
                            <form method="POST" action="{{ route('quizzes.end', $quiz) }}"
                                  onsubmit="return confirm('End the quiz now? Everyone still attempting will be submitted.')">
                                @csrf
                                <button class="qf-btn qf-btn-dark qf-btn-sm">End quiz now</button>
                            </form>
                        @else
                            <span class="text-sm qf-muted">
                                Ended at {{ ($quiz->ended_at ?? $quiz->endsAt())->format('g:i A') }}.
                            </span>
                        @endif

                        @if ($phase !== 'lobby')
                            <form method="POST" action="{{ route('quizzes.reset', $quiz) }}"
                                  onsubmit="return confirm('Start over? This deletes ALL student attempts and results for this quiz.')">
                                @csrf
                                <button class="qf-btn qf-btn-danger qf-btn-sm">Start over (deletes results)</button>
                            </form>
                        @endif
                    </div>
                </section>
            </div>
        @endif

        {{-- ============ Questions ============ --}}
        <div x-show="tab === 'questions'" x-cloak class="space-y-6">

            @if ($quiz->status === 'draft')
                <section class="qf-card qf-card-pad" x-data="{ open: @js($aiOpen), loading: false }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div style="flex: 1 1 16rem">
                            <h2 class="qf-h3">Write questions with AI</h2>
                            <p class="qf-muted text-sm mt-1">Describe the topic or paste your paper pattern. You can edit every question afterwards.</p>
                        </div>
                        <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" x-show="!open" @click="open = true">Open</button>
                    </div>

                    <form method="POST" action="{{ route('quizzes.generate', $quiz) }}" class="mt-5 space-y-5"
                          x-show="open" x-cloak @submit="loading = true">
                        @csrf

                        <div>
                            <x-input-label for="instructions" value="What should the quiz cover?" />
                            <textarea id="instructions" name="instructions" rows="4" required class="qf-input"
                                      placeholder="Chapter 3 on SDLC models. Include waterfall, agile and spiral.">{{ old('instructions') }}</textarea>
                            <x-input-error :messages="$errors->get('instructions')" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <x-input-label for="count" value="How many questions (up to 30)" />
                                <x-text-input id="count" type="number" min="1" max="30" name="count" :value="old('count', 10)" />
                                <x-input-error :messages="$errors->get('count')" />
                            </div>
                            <div>
                                <x-input-label for="difficulty" value="Difficulty" />
                                <select id="difficulty" name="difficulty" class="qf-input">
                                    @foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('difficulty', 'medium') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <span class="qf-label">Question types</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($typeLabels as $value => $label)
                                    <label class="qf-chip">
                                        <input type="checkbox" name="types[]" value="{{ $value }}" @checked(in_array($value, old('types', ['mcq'])))>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('types')" />
                        </div>

                        <button type="submit" class="qf-btn qf-btn-primary" :disabled="loading">
                            <span x-show="!loading">Write the questions</span>
                            <span x-show="loading" x-cloak>Writing questions, this can take up to 2 minutes</span>
                        </button>
                    </form>
                </section>
            @endif

            <section class="qf-card">
                <div class="flex flex-wrap items-center justify-between gap-3 p-5" style="border-bottom: 2px solid var(--qf-line)">
                    <h2 class="qf-h3">Questions</h2>
                    <a href="{{ route('quizzes.questions.create', $quiz) }}" class="qf-btn qf-btn-ghost qf-btn-sm">Add a question</a>
                </div>

                @forelse ($quiz->questions as $question)
                    <article class="qf-q">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex gap-3" style="flex: 1 1 16rem; min-width: 0">
                                <span class="qf-q-num">{{ $loop->iteration }}</span>
                                <div style="min-width: 0">
                                    <p class="font-bold qf-wrap">{{ $question->body }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                        <span class="qf-badge qf-badge-draft">{{ $typeLabels[$question->type] ?? $question->type }}</span>
                                        <span class="qf-muted">{{ $question->marks }} {{ \Illuminate\Support\Str::plural('mark', $question->marks) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="qf-actions">
                                <a href="{{ route('questions.edit', $question) }}" class="qf-btn qf-btn-ghost qf-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('questions.destroy', $question) }}"
                                      onsubmit="return confirm('Delete this question?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="qf-btn qf-btn-danger qf-btn-sm">Delete</button>
                                </form>
                            </div>
                        </div>

                        <div style="margin-left: 2.8rem">
                            @if ($question->type === 'short')
                                <div class="qf-opt is-correct">
                                    <span class="sr-only">Model answer:</span>
                                    <span class="qf-wrap">{{ $question->model_answer }}</span>
                                </div>
                                @if (!empty($question->keywords))
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <span class="text-sm qf-muted">Keywords</span>
                                        @foreach ($question->keywords as $keyword)
                                            <span class="qf-pill is-sm">{{ $keyword }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                @foreach ($question->options as $option)
                                    <div class="qf-opt {{ $option->is_correct ? 'is-correct' : '' }}">
                                        <span aria-hidden="true">{{ $option->is_correct ? '✓' : '○' }}</span>
                                        @if ($option->is_correct)<span class="sr-only">Correct answer:</span>@endif
                                        <span class="qf-wrap">{{ $option->body }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="qf-empty">
                        <h3 class="qf-h3">No questions yet</h3>
                        <p class="qf-muted mt-2">Use the AI box above, or add a question yourself.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>

    @if ($published)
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

                    badge(a) {
                        if (a.status === 'in_progress' && !a.connected) return 'qf-badge-danger';
                        return { joined: 'qf-badge-draft', in_progress: 'qf-badge-running', submitted: 'qf-badge-ended', auto_submitted: 'qf-badge-lobby', missed: 'qf-badge-draft' }[a.status] || 'qf-badge-draft';
                    },

                    pct(a) {
                        return this.total > 0 ? Math.min(100, Math.round((a.answered / this.total) * 100)) : 0;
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
                            if (d.phase !== this.phase) location.reload();
                        } catch (e) { /* try again next time */ }
                    },
                };
            }
        </script>
    @endif
</x-app-layout>