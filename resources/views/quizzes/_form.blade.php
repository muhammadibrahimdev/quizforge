@php $quiz = $quiz ?? null; @endphp

<div>
    <x-input-label for="title" value="Quiz title" />
    <x-text-input id="title" name="title" :value="old('title', $quiz->title ?? '')" placeholder="e.g. Software Engineering, Chapter 3" required autofocus />
    <x-input-error :messages="$errors->get('title')" />
</div>

<div>
    <x-input-label for="subject" value="Subject (optional)" />
    <x-text-input id="subject" name="subject" :value="old('subject', $quiz->subject ?? '')" />
    <x-input-error :messages="$errors->get('subject')" />
</div>

<div>
    <x-input-label for="description" value="Description (optional)" />
    <textarea id="description" name="description" rows="3" class="qf-input" placeholder="Shown to you only. Students see the title.">{{ old('description', $quiz->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="duration_minutes" value="Time per student (minutes)" />
        <x-text-input id="duration_minutes" type="number" min="1" max="300" name="duration_minutes" :value="old('duration_minutes', $quiz->duration_minutes ?? 30)" required />
        <x-input-error :messages="$errors->get('duration_minutes')" />
    </div>
    <div>
        <x-input-label for="late_join_minutes" value="Late joining allowed for (minutes)" />
        <x-text-input id="late_join_minutes" type="number" min="0" max="60" name="late_join_minutes" :value="old('late_join_minutes', $quiz->late_join_minutes ?? 5)" required />
        <p class="qf-hint">Counted from the moment you press Start.</p>
        <x-input-error :messages="$errors->get('late_join_minutes')" />
    </div>
</div>

<div>
    <span class="qf-label">When a student leaves the quiz screen</span>
    @php $policy = old('violation_policy', $quiz->violation_policy ?? 'warning'); @endphp
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="qf-choice">
            <input type="radio" name="violation_policy" value="warning" @checked($policy === 'warning')>
            <div>
                <div class="font-bold">Warn once</div>
                <div class="text-sm qf-muted">Leaving for more than 3 seconds gives a warning. The next time submits the quiz.</div>
            </div>
        </label>
        <label class="qf-choice">
            <input type="radio" name="violation_policy" value="strict" @checked($policy === 'strict')>
            <div>
                <div class="font-bold">Strict</div>
                <div class="text-sm qf-muted">Leaving for more than 3 seconds submits the quiz right away.</div>
            </div>
        </label>
    </div>
    <x-input-error :messages="$errors->get('violation_policy')" />
</div>

<label class="flex items-center gap-3">
    <input type="checkbox" name="shuffle" value="1" class="qf-check" @checked(old('shuffle', $quiz->shuffle ?? true))>
    <span class="font-bold">Shuffle questions and options for each student</span>
</label>