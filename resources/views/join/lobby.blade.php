<x-guest-layout>
    <div class="text-center">
        <div class="qf-result-icon" aria-hidden="true">✓</div>
        <h1 class="qf-h2">You're in</h1>
        <p class="font-bold mt-2 qf-wrap">{{ $attempt->student_name }}, {{ $attempt->roll_no }}</p>
        <p class="qf-muted mt-1 qf-wrap">{{ $attempt->quiz->title }}</p>

        <div class="qf-dots mt-6" aria-hidden="true"><span></span><span></span><span></span></div>
        <p class="font-bold mt-3">Waiting for your teacher to start</p>
        <p class="qf-hint">This page moves on by itself. Keep it open.</p>
    </div>

    <ul class="qf-rules mt-6">
        <li>The quiz opens in fullscreen.</li>
        <li>Switching tabs or apps is recorded.</li>
        <li>Questions come one at a time, and you can't go back.</li>
    </ul>

    <script>
        const statusUrl = @json(route('attempt.status', $attempt));
        const quizUrl = @json(route('attempt.quiz', $attempt));

        setInterval(async () => {
            try {
                const r = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                const d = await r.json();
                if (d.started || d.ended) window.location = quizUrl;
            } catch (e) { /* ignore, try again */ }
        }, 3000);
    </script>
</x-guest-layout>