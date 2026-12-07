<x-guest-layout>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <div x-data="quizApp(@js($config))" @contextmenu.prevent @copy.prevent @cut.prevent @paste.prevent
        class="select-none">

        {{-- watermark with the student's name --}}
        <div class="pointer-events-none fixed inset-0 z-10 overflow-hidden select-none" aria-hidden="true">
            <div
                class="absolute -inset-20 flex flex-wrap content-around justify-around -rotate-12 opacity-10 text-lg font-semibold text-gray-900">
                @for ($i = 0; $i < 40; $i++)
                    <span class="p-6">{{ $attempt->student_name }} · {{ $attempt->roll_no }}</span>
                @endfor
            </div>
        </div>

        {{-- full-screen messages: start, away, checking, warning --}}
        <div x-show="view !== 'quiz'" x-cloak class="fixed inset-0 z-50 bg-white flex items-center justify-center p-6">
            <div class="max-w-md w-full text-center space-y-4">

                <div x-show="view === 'gate'" class="space-y-4">
                    <h2 class="text-xl font-semibold">{{ $attempt->quiz->title }}</h2>
                    <ul class="text-sm text-gray-600 text-left list-disc ps-5 space-y-1">
                        <li>The quiz opens in fullscreen.</li>
                        <li>Leaving fullscreen, switching tabs or windows is recorded.</li>
                        <li x-show="cfg.policy === 'strict'">Leaving for more than 3 seconds submits your quiz
                            immediately.</li>
                        <li x-show="cfg.policy !== 'strict'">Leaving for more than 3 seconds gives a warning. The next
                            time, your quiz is submitted automatically.</li>
                        <li>You cannot go back to a previous question.</li>
                    </ul>
                    <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
                    <button type="button" @click="start()" class="px-4 py-2 bg-gray-800 text-white rounded-md">Start
                        quiz in fullscreen</button>
                </div>

                <div x-show="view === 'away'" class="space-y-4">
                    <h2 class="text-xl font-semibold text-red-700">You left the quiz screen</h2>
                    <p class="text-sm text-gray-600">This has been recorded. Return to the quiz now.</p>
                    <button type="button" @click="resume()" class="px-4 py-2 bg-gray-800 text-white rounded-md">Return
                        to quiz</button>
                </div>

                <div x-show="view === 'wait'">
                    <p class="text-gray-600">Checking...</p>
                </div>

                <div x-show="view === 'warning'" class="space-y-4">
                    <h2 class="text-xl font-semibold text-red-700">Warning</h2>
                    <p class="text-sm text-gray-700">You were away from the quiz for more than 3 seconds. Your next
                        violation will submit the quiz automatically.</p>
                    <button type="button" @click="view = 'quiz'"
                        class="px-4 py-2 bg-gray-800 text-white rounded-md">Continue quiz</button>
                </div>
            </div>
        </div>

        {{-- the quiz --}}
        <div x-show="view === 'quiz'" x-cloak class="relative z-20">
            <div class="flex justify-between text-sm text-gray-600 mb-4">
                <span>Question <span x-text="number"></span> of <span x-text="total"></span></span>
                <span class="font-mono" x-text="clock()"></span>
            </div>

            <p class="font-medium text-gray-900" x-text="q.body"></p>
            <p class="text-xs text-gray-500"><span x-text="q.marks"></span> mark(s)</p>

            <template x-if="q.type === 'short'">
                <textarea x-model="text" rows="4"
                    class="mt-4 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
            </template>

            <div x-show="q.type !== 'short'" class="mt-4 space-y-2">
                <template x-for="o in q.options" :key="o.id">
                    <label class="flex items-center gap-2 p-3 border rounded-md cursor-pointer">
                        <input type="radio" name="option" :checked="chosen === o.id" @change="chosen = o.id">
                        <span x-text="o.body"></span>
                    </label>
                </template>
            </div>

            <p x-show="error" x-text="error" class="mt-2 text-sm text-red-600"></p>

            <button type="button" @click="next()" :disabled="!canNext() || busy"
                class="mt-6 px-4 py-2 bg-gray-800 text-white rounded-md disabled:opacity-40 disabled:cursor-not-allowed"
                x-text="number === total ? 'Finish' : 'Next'"></button>

            <div class="mt-6 text-center" x-data="{ ask: false }">
                <button type="button" x-show="!ask" @click="ask = true" class="text-sm text-red-600 underline">Leave
                    quiz</button>
                <div x-show="ask" x-cloak class="text-sm text-gray-700">
                    Submit and leave? You cannot rejoin.
                    <form method="POST" action="{{ route('attempt.leave', $attempt) }}" class="inline"
                        @submit="monitoring = false">
                        @csrf
                        <button class="ms-2 text-red-600 font-medium">Yes, leave</button>
                    </form>
                    <button type="button" @click="ask = false" class="ms-3 text-gray-600">Cancel</button>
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

                    document.addEventListener('visibilitychange', () => this.check());
                    document.addEventListener('fullscreenchange', () => this.check());
                    window.addEventListener('blur', () => this.check());
                    window.addEventListener('focus', () => this.check());

                    setInterval(() => this.ping(), 10000);
                },

                clock() {
                    return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0');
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


                canNext() {
                    return this.q.type === 'short' ? this.text.trim().length > 0 : this.chosen !== null;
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
                        try { await document.documentElement.requestFullscreen(); } catch (e) { }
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
</x-guest-layout>