<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">My quizzes</h2>
            <a href="{{ route('quizzes.create') }}" class="text-indigo-600 font-medium">+ New quiz</a>
        </div>
    </x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif
        <div class="bg-white shadow sm:rounded-lg divide-y">
            @forelse ($quizzes as $quiz)
                <div class="p-4 flex justify-between items-center">
                    <div>
                        <a href="{{ route('quizzes.show', $quiz) }}" class="font-medium text-gray-900">{{ $quiz->title }}</a>
                        <div class="text-sm text-gray-500">
                            {{ $quiz->questions_count }} questions · {{ $quiz->duration_minutes }} min · {{ ucfirst($quiz->status) }}
                        </div>
                    </div>
                    <a href="{{ route('quizzes.edit', $quiz) }}" class="text-sm text-indigo-600">Edit</a>
                </div>
            @empty
                <p class="p-6 text-gray-500">No quizzes yet. Create your first one.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
