<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $quiz->title }}</h2></x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <p class="text-gray-600">{{ $quiz->description ?: 'No description.' }}</p>
            <p class="mt-2 text-sm text-gray-500">
                {{ $quiz->duration_minutes }} min · Policy: {{ $quiz->violation_policy }} · Status: {{ $quiz->status }}
            </p>
            <div class="mt-4 flex gap-4">
                <a href="{{ route('quizzes.edit', $quiz) }}" class="text-indigo-600">Edit</a>
                <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete this quiz?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-red-600">Delete</button>
                </form>
            </div>
        </div>
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <h3 class="font-medium">Questions ({{ $quiz->questions->count() }})</h3>
            <p class="text-sm text-gray-500 mt-1">Adding questions comes in the next step.</p>
        </div>
    </div>
</x-app-layout>