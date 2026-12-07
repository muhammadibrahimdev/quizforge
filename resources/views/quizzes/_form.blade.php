@php $quiz = $quiz ?? null; @endphp

<div>
    <x-input-label for="title" :value="__('Title')" />
    <x-text-input id="title" class="block mt-1 w-full" name="title" :value="old('title', $quiz->title ?? '')"
        required />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="subject" :value="__('Subject')" />
    <x-text-input id="subject" class="block mt-1 w-full" name="subject" :value="old('subject', $quiz->subject ?? '')" />
    <x-input-error :messages="$errors->get('subject')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" :value="__('Description')" />
    <textarea id="description" name="description" rows="3"
        class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $quiz->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="duration_minutes" :value="__('Duration (minutes)')" />
    <x-text-input id="duration_minutes" type="number" class="block mt-1 w-full" name="duration_minutes"
        :value="old('duration_minutes', $quiz->duration_minutes ?? 30)" required />
    <x-input-error :messages="$errors->get('duration_minutes')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="late_join_minutes" :value="__('Students can still join for (minutes after start)')" />
    <x-text-input id="late_join_minutes" type="number" class="block mt-1 w-full" name="late_join_minutes"
        :value="old('late_join_minutes', $quiz->late_join_minutes ?? 5)" required />
    <x-input-error :messages="$errors->get('late_join_minutes')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="violation_policy" :value="__('Violation policy')" />
    <select id="violation_policy" name="violation_policy"
        class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
        <option value="warning" @selected(old('violation_policy', $quiz->violation_policy ?? 'warning') === 'warning')>
            Warning first, then auto-submit</option>
        <option value="strict" @selected(old('violation_policy', $quiz->violation_policy ?? '') === 'strict')>Strict:
            auto-submit on first violation</option>
    </select>
    <x-input-error :messages="$errors->get('violation_policy')" class="mt-2" />
</div>

<div class="mt-4">
    <label class="inline-flex items-center">
        <input type="checkbox" name="shuffle" value="1" class="rounded border-gray-300" @checked(old('shuffle', $quiz->shuffle ?? true))>
        <span class="ms-2 text-sm text-gray-600">Shuffle questions and options for each student</span>
    </label>
</div>