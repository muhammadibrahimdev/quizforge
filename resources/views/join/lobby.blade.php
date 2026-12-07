<x-guest-layout>
    <div class="text-center">
        <h2 class="text-lg font-semibold">{{ $attempt->quiz->title }}</h2>
        <p class="text-sm text-gray-500 mt-1">{{ $attempt->student_name }} ({{ $attempt->roll_no }})</p>
        <p id="msg" class="mt-6 text-gray-700">Waiting for the teacher to start the quiz...</p>
    </div>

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