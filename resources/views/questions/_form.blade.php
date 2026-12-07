@php
    $q = $question ?? null;
    $opts = $q && $q->type === 'mcq' ? $q->options->pluck('body')->all() : [];
    $correctIdx = $q && $q->type === 'mcq' ? $q->options->search(fn ($o) => $o->is_correct) : null;
    $tf = $q && $q->type === 'true_false'
        ? strtolower($q->options->firstWhere('is_correct', true)?->body ?? 'true') : 'true';
@endphp

<div x-data="{ type: @js(old('type', $q->type ?? 'mcq')) }" class="space-y-5">

    <div>
        <span class="qf-label">Question type</span>
        <div class="flex flex-wrap gap-2">
            @foreach (['mcq' => 'Multiple choice', 'true_false' => 'True or false', 'short' => 'Short answer'] as $value => $label)
                <label class="qf-chip">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('type')" />
    </div>

    <div>
        <x-input-label for="body" value="Question" />
        <textarea id="body" name="body" rows="3" class="qf-input">{{ old('body', $q->body ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('body')" />
    </div>

    <div>
        <x-input-label for="marks" value="Marks" />
        <x-text-input id="marks" type="number" min="1" max="100" name="marks" style="max-width: 8rem" :value="old('marks', $q->marks ?? 1)" />
        <x-input-error :messages="$errors->get('marks')" />
    </div>

    {{-- multiple choice --}}
    <div x-show="type === 'mcq'" x-cloak class="space-y-3">
        <span class="qf-label">Answer options. Select the correct one.</span>
        @for ($i = 0; $i < 4; $i++)
            <div>
                <div class="qf-optedit">
                    <input type="radio" name="correct" value="{{ $i }}" aria-label="Option {{ $i + 1 }} is correct"
                           @checked((string) old('correct', $correctIdx) === (string) $i)>
                    <input type="text" name="options[]" class="qf-input" placeholder="Option {{ $i + 1 }}"
                           value="{{ old('options.' . $i, $opts[$i] ?? '') }}">
                </div>
                <x-input-error :messages="$errors->get('options.' . $i)" />
            </div>
        @endfor
        <x-input-error :messages="$errors->get('options')" />
        <x-input-error :messages="$errors->get('correct')" />
    </div>

    {{-- true or false --}}
    <div x-show="type === 'true_false'" x-cloak>
        <span class="qf-label">Correct answer</span>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="qf-choice">
                <input type="radio" name="tf_answer" value="true" @checked(old('tf_answer', $tf) === 'true')>
                <div class="font-bold">True</div>
            </label>
            <label class="qf-choice">
                <input type="radio" name="tf_answer" value="false" @checked(old('tf_answer', $tf) === 'false')>
                <div class="font-bold">False</div>
            </label>
        </div>
        <x-input-error :messages="$errors->get('tf_answer')" />
    </div>

    {{-- short answer --}}
    <div x-show="type === 'short'" x-cloak class="space-y-5">
        <div>
            <x-input-label for="model_answer" value="Model answer" />
            <textarea id="model_answer" name="model_answer" rows="3" class="qf-input">{{ old('model_answer', $q->model_answer ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('model_answer')" />
        </div>
        <div>
            <x-input-label for="keywords" value="Keywords" />
            <x-text-input id="keywords" name="keywords" placeholder="needs, present, future, generations"
                          :value="old('keywords', $q && $q->keywords ? implode(', ', $q->keywords) : '')" />
            <p class="qf-hint">Separate with commas. Use 3 to 6 single words that every correct answer contains. Answers that match are marked instantly, and the rest are checked by AI.</p>
            <x-input-error :messages="$errors->get('keywords')" />
        </div>
    </div>

    <div>
        <x-input-label for="explanation" value="Explanation (optional)" />
        <textarea id="explanation" name="explanation" rows="2" class="qf-input">{{ old('explanation', $q->explanation ?? '') }}</textarea>
        <p class="qf-hint">A note for you. Students don't see it.</p>
    </div>
</div>