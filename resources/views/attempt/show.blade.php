<x-quiz-layout>
    <div x-data="quizApp(@js($config))" @contextmenu.prevent @copy.prevent @cut.prevent @paste.prevent class="select-none">

        {{-- name watermark, above the content so a photo of the screen can be traced --}}
        <div class="qf-watermark" aria-hidden="true">
            <div class="qf-watermark-inner">
                @for ($i = 0; $i < 40; $i++)
                    <span>{{ $attempt->student_name }}, {{ $attempt->roll_no }}</span>
                @endfor
            </div>
        </div>

        {{-- full-screen messages: start, away, checking, warning --}}
        <div x-show="view !== 'quiz'" x-cloak class="qf-overlay">
            <div class="qf-overlay-card">

                <div x-show="view === 'gate'" class="space-y-5">
                    <h1 class="qf-h2 qf-wrap">{{ $attempt->quiz->title }}</h1>
                    <ul class="qf-rules">
                        <li x-show="fsSupported">The quiz opens in fullscreen. Leaving fullscreen is recorded.</li>
                        <li>Switching tabs, windows or apps is recorded.</li>
                        <li x-show="cfg.policy === 'strict'">Staying away for more than 3 seconds submits your quiz right away.</li>
                        <li x-show="cfg.policy !== 'strict'">Staying away for more than 3 seconds gives a warning. The next time, your quiz is submitted.</li>
                        <li>You cannot go back to an earlier question.</li>
                    </ul>
                    <p x-show="error" x-text="error" class="qf-error"></p>
                    <button type="button" @click="start()" class="qf-btn qf-btn-primary qf-btn-block"
                            x-text="fsSupported ? 'Start quiz in fullscreen' : 'Start quiz'"></button>
                </div>

                <div x-show="view === 'away'" class="space-y-4">
                    <div class="qf-result-icon is-warn" aria-hidden="true">!</div>
                    <h1 class="qf-h2">You left the quiz screen</h1>
                    <p class="qf-muted">This has been recorded. Return to the quiz now.</p>
                    <button type="button" @click="resume()" class="qf-btn qf-btn-primary qf-btn-block">Return to quiz</button>
                </div>

                <div x-show="view === 'wait'" class="space-y-4">
                    <div class="qf-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                    <p class="qf-muted">Checking...</p>
                </div>

                <div x-show="view === 'warning'" class="space-y-4">
                    <div class="qf-result-icon is-warn" aria-hidden="true">!</div>
                    <h1 class="qf-h2">This is a warning</h1>
                    <p class="qf-muted">You were away from the quiz for more than 3 seconds. If you leave again, your quiz will be submitted automatically.</p>
                    <button type="button" @click="view = 'quiz'" class="qf-btn qf-btn-primary qf-btn-block">Continue quiz</button>
                </div>
            </div>
        </div>

        {{-- the quiz --}}
        <div x-show="view === 'quiz'" x-cloak class="relative z-20">
            <header class="qf-quizbar">
                <div class="qf-quizbar-top">
                    <span class="qf-quizbar-title qf-wrap">{{ $attempt->quiz->title }}</span>
                    <span class="qf-timer" :class="left <= 60 ? 'is-low' : ''" role="timer" x-text="clock()"></span>
                </div>
                <div class="qf-meter"><i :style="'width:' + (((number - 1) / total) * 100) + '%'"></i></div>
                <div class="text-sm qf-muted mt-2">Question <span x-text="number"></span> of <span x-text="total"></span></div>
            </header>

            <section class="qf-card qf-card-pad mt-4">
                <p class="qf-question qf-wrap" x-text="q.body"></p>
                <p class="text-sm qf-muted mt-2"><span x-text="q.marks"></span> <span x-text="q.marks === 1 ? 'mark' : 'marks'"></span></p>

                <template x-if="q.type === 'short'">
                    <textarea x-model="text" rows="5" class="qf-input mt-5" placeholder="Type your answer"></textarea>
                </template>

                <div x-show="q.type !== 'short'" class="mt-5 grid gap-3">
                    <template x-for="(o, i) in q.options" :key="o.id">
                        <label class="qf-choice">
                            <input type="radio" name="option" :value="o.id" :checked="chosen === o.id" @change="chosen = o.id">
                            <div class="qf-choice-row">
                                <span class="qf-choice-key" x-text="String.fromCharCode(65 + i)"></span>
                                <span class="qf-wrap" x-text="o.body"></span>
                            </div>
                        </label>
                    </template>
                </div>
            </section>

            <p x-show="error" x-text="error" class="qf-error mt-3"></p>

            <button type="button" @click="next()" :disabled="!canNext() || busy"
                    class="qf-btn qf-btn-primary qf-btn-block mt-5"
                    x-text="number === total ? 'Finish quiz' : 'Next question'"></button>
            <p x-show="!canNext()" class="qf-hint text-center">Answer the question to continue. You can't come back to it later.</p>

            <div class="mt-8 text-center" x-data="{ ask: false }">
                <button type="button" x-show="!ask" @click="ask = true" class="qf-link text-sm" style="color: var(--qf-rose); text-decoration-color: var(--qf-rose)">Leave quiz</button>
                <div x-show="ask" x-cloak class="qf-card qf-card-pad text-sm">
                    <p class="font-bold">Submit and leave? You can't rejoin.</p>
                    <div class="qf-actions mt-3" style="justify-content: center">
                        <form method="POST" action="{{ route('attempt.leave', $attempt) }}" @submit="monitoring = false">
                            @csrf
                            <button class="qf-btn qf-btn-danger qf-btn-sm">Yes, submit and leave</button>
                        </form>
                        <button type="button" @click="ask = false" class="qf-btn qf-btn-ghost qf-btn-sm">Stay in the quiz</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function quizApp(cfg) {
            return {
                cfg,
                q: cfg.state.question,
                number: cfg.state.number,
                total: cfg.state.total,
                left: cfg.state.remaining,
                chosen: null,
                text: '',
                busy: false,
                error: '',
                view: 'gate',            // gate | quiz | away | wait | warning
                monitoring: false,
                away: false,
                reason: 'focus_lost',
                reloading: false,
                pendingAway: cfg.pendingAway,
                fsSupported: !!document.documentElement.requestFullscreen,

                init() {
                    setInterval(() => {
                        if (this.left > 0) this.left--;
                        if (this.left <= 0 && !this.reloading) {
                            this.reloading = true;
                            this.monitoring = false;
                            location.reload();   // the server sees the time is over and submits
                        }
                    }, 1000);

                    setInterval(() => this.ping(), 10000);

                    document.addEventListener('visibilitychange', () => this.check());
                    document.addEventListener('fullscreenchange', () => this.check());
                    window.addEventListener('blur', () => this.check());
                    window.addEventListener('focus', () => this.check());
                },

                clock() {
                    return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0');
                },

                canNext() {
                    return this.q.type === 'short' ? this.text.trim().length > 0 : this.chosen !== null;
                },

                async ping() {
                    if (this.reloading) return;
                    try {
                        const res = await fetch(cfg.urls.ping, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                        });
                        if (!res.ok) return;
                        const r = await res.json();
                        if (r.redirect) { this.monitoring = false; location.href = r.redirect; }
                    } catch (e) { /* ignore, try again */ }
                },

                async post(url, data) {
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            keepalive: true,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': cfg.csrf,
                            },
                            body: JSON.stringify(data || {}),
                        });
                        if (res.status === 204) return {};
                        if (!res.ok) { this.error = 'Something went wrong. Please try again.'; return null; }
                        return await res.json();
                    } catch (e) {
                        this.error = 'Connection problem. Please try again.';
                        return null;
                    }
                },

                async start() {
                    this.error = '';
                    if (this.fsSupported) {
                        try {
                            await document.documentElement.requestFullscreen();
                        } catch (e) {
                            this.error = 'Fullscreen is required for this quiz. Please allow it and try again.';
                            return;
                        }
                    }
                    this.monitoring = true;
                    if (this.pendingAway) {
                        this.pendingAway = false;
                        await this.returned();
                        return;
                    }
                    this.view = 'quiz';
                },

                async resume() {
                    if (this.fsSupported && !document.fullscreenElement) {
                        try { await document.documentElement.requestFullscreen(); } catch (e) {}
                    }
                    this.check();
                },

                isAway() {
                    if (document.hidden) return true;
                    if (this.fsSupported && !document.fullscreenElement) return true;
                    if (!document.hasFocus()) return true;
                    return false;
                },

                check() {
                    if (!this.monitoring) return;
                    const away = this.isAway();

                    if (away && !this.away) {
                        this.away = true;
                        this.reason = document.hidden ? 'tab_hidden'
                            : (this.fsSupported && !document.fullscreenElement ? 'fullscreen_exit' : 'focus_lost');
                        this.view = 'away';
                        this.post(cfg.urls.away, {});
                    } else if (!away && this.away) {
                        this.returned();
                    }
                },

                async returned() {
                    this.away = false;
                    this.view = 'wait';
                    const r = await this.post(cfg.urls.back, { reason: this.reason });
                    if (this.away) return;                      // left again while waiting
                    if (!r) { this.view = 'quiz'; return; }
                    if (r.redirect) { this.monitoring = false; location.href = r.redirect; return; }
                    this.view = r.status === 'warning' ? 'warning' : 'quiz';
                },

                async next() {
                    if (this.busy || !this.canNext()) return;
                    this.busy = true;
                    this.error = '';

                    const payload = { question_id: this.q.id };
                    if (this.q.type === 'short') payload.text_answer = this.text;
                    else payload.option_id = this.chosen;

                    const r = await this.post(cfg.urls.answer, payload);
                    this.busy = false;
                    if (!r) return;

                    if (r.finished) { this.monitoring = false; location.href = r.redirect; return; }

                    this.q = r.question;
                    this.number = r.number;
                    this.total = r.total;
                    this.left = r.remaining;
                    this.chosen = null;
                    this.text = '';
                },
            };
        }
    </script>
</x-quiz-layout>