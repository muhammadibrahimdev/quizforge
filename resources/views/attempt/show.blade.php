<x-guest-layout>
    <div x-data="{ chosen: false, left: {{ $attempt->remainingSeconds() }} }"
         x-init="setInterval(() => { left--; if (left <= 0) location.reload(); }, 1000)">

        <div class="flex justify-between text-sm text-gray-600 mb-4">
            <span>Question {{ $number }} of {{ $total }}</span>
            <span class="font-mono"
                  x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')"></span>
        </div>

        <form method="POST" action="{{ route('attempt.answer', $attempt) }}">
            @csrf
            <input type="hidden" name="question_id" value="{{ $question->id }}">

            <p class="font-medium text-gray-900">{{ $question->body }}</p>
            <p class="text-xs text-gray-500">{{ $question->marks }} mark(s)</p>

            @if ($question->type === 'short')
                <textarea name="text_answer" rows="4"
                          x-on:input="chosen = $event.target.value.trim().length > 0"
                          class="mt-4 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
            @else
                <div class="mt-4 space-y-2">
                    @foreach ($options as $option)
                        <label class="flex items-center gap-2 p-3 border rounded-md cursor-pointer">
                            <input type="radio" name="option_id" value="{{ $option->id }}" x-on:change="chosen = true">
                            <span>{{ $option->body }}</span>
                        </label>
                    @endforeach
                </div>
            @endif

            @if ($errors->any())
                <p class="mt-2 text-sm text-red-600">{{ $errors->first() }}</p>
            @endif

            <button type="submit" x-bind:disabled="!chosen"
                    class="mt-6 px-4 py-2 bg-gray-800 text-white rounded-md disabled:opacity-40 disabled:cursor-not-allowed">
                {{ $number === $total ? 'Finish' : 'Next' }}
            </button>
        </form>

        <form method="POST" action="{{ route('attempt.leave', $attempt) }}" class="mt-6 text-center"
              onsubmit="return confirm('Leave and submit the quiz? You cannot rejoin.')">
            @csrf
            <button class="text-sm text-red-600 underline">Leave quiz</button>
        </form>
    </div>
</x-guest-layout>