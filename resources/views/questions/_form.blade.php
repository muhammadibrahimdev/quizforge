@php
    $q = $question ?? null;
    $opts = $q && $q->type === 'mcq' ? $q->options->pluck('body')->all() : [];
    $correctIdx = $q && $q->type === 'mcq' ? $q->options->search(fn ($o) => $o->is_correct) : null;
    $tf = $q && $q->type === 'true_false'
        ? strtolower($q->options->firstWhere('is_correct', true)?->body ?? 'true') : 'true';
@endphp

<div x-data="{ type: '{{ old('type', $q->type ?? 'mcq') }}' }">
    <div>
        <x-input-label for="type" value="Question type" />
        <select id="type" name="type" x-model="type" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
            <option value="mcq">Multiple choice (MCQ)</option>
            <option value="true_false">True / False</option>
            <option value="short">Short answer</option>
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <div class="mt-4">
        <x-input-label for="body" value="Question" />
        <textarea id="body" name="body" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('body', $q->body ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('body')" class="mt-2" />
    </div>

    <div class="mt-4">
        <x-input-label for="marks" value="Marks" />
        <x-text-input id="marks" type="number" name="marks" class="block mt-1 w-32" :value="old('marks', $q->marks ?? 1)" />
        <x-input-error :messages="$errors->get('marks')" class="mt-2" />
    </div>

    {{-- MCQ --}}
    <div x-show="type === 'mcq'" class="mt-4 space-y-2">
        <x-input-label value="Options (select the correct one)" />
        @for ($i = 0; $i < 4; $i++)
            <div class="flex items-center gap-2">
                <input type="radio" name="correct" value="{{ $i }}" @checked((string) old('correct', $correctIdx) === (string) $i)>
                <input type="text" name="options[]" value="{{ old('options.' . $i, $opts[$i] ?? '') }}"
                       placeholder="Option {{ $i + 1 }}" class="w-full border-gray-300 rounded-md shadow-sm">
            </div>
            <x-input-error :messages="$errors->get('options.' . $i)" />
        @endfor
        <x-input-error :messages="$errors->get('options')" />
        <x-input-error :messages="$errors->get('correct')" />
    </div>

    {{-- True / False --}}
    <div x-show="type === 'true_false'" class="mt-4">
        <x-input-label value="Correct answer" />
        <label class="me-4"><input type="radio" name="tf_answer" value="true" @checked(old('tf_answer', $tf) === 'true')> True</label>
        <label><input type="radio" name="tf_answer" value="false" @checked(old('tf_answer', $tf) === 'false')> False</label>
        <x-input-error :messages="$errors->get('tf_answer')" class="mt-2" />
    </div>

    {{-- Short answer --}}
    <div x-show="type === 'short'" class="mt-4 space-y-4">
        <div>
            <x-input-label for="model_answer" value="Model answer" />
            <textarea id="model_answer" name="model_answer" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('model_answer', $q->model_answer ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('model_answer')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="keywords" value="Keywords (comma separated)" />
            <x-text-input id="keywords" name="keywords" class="block mt-1 w-full" :value="old('keywords', $q && $q->keywords ? implode(', ', $q->keywords) : '')" />
            <x-input-error :messages="$errors->get('keywords')" class="mt-2" />
        </div>
    </div>

    <div class="mt-4">
        <x-input-label for="explanation" value="Explanation (optional)" />
        <textarea id="explanation" name="explanation" rows="2" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('explanation', $q->explanation ?? '') }}</textarea>
    </div>
</div>