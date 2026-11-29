<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">Results: {{ $quiz->title }}</h2>
            <div class="flex gap-4">
                <a href="{{ route('quizzes.show', $quiz) }}" class="text-sm text-indigo-600">Back to quiz</a>
                <a href="{{ route('quizzes.export', $quiz) }}" class="text-sm text-indigo-600">Export CSV</a>
            </div>
        </div>
    </x-slot>
    <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        @if ($attempts->sum('pending_count') > 0)
            <form method="POST" action="{{ route('quizzes.grade', $quiz) }}" class="mb-4">
                @csrf
                <button class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                    Grade {{ $attempts->sum('pending_count') }} pending answer(s) with AI
                </button>
            </form>
        @endif
        <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">Student</th>
                        <th class="p-3">Roll no</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Score</th>
                        <th class="p-3">Violations</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($attempts as $a)
                        <tr>
                            <td class="p-3">{{ $a->student_name }}</td>
                            <td class="p-3">{{ $a->roll_no }}</td>
                            <td class="p-3">{{ str_replace('_', ' ', $a->status) }}</td>
                            <td class="p-3">
                                @if ($a->score !== null)
                                    {{ rtrim(rtrim(number_format($a->score, 2), '0'), '.') }} / {{ $totalMarks }}
                                    @if ($a->pending_count > 0)
                                        <span class="text-xs text-yellow-700">({{ $a->pending_count }} pending)</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-3">{{ $a->violation_count }}</td>
                            <td class="p-3"><a href="{{ route('results.show', $a) }}" class="text-indigo-600">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-gray-500">No students have joined yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>