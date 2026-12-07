<x-app-layout>
    <div class="qf-container py-8">
        <a href="{{ route('quizzes.show', $question->quiz) }}" class="qf-link text-sm">Back to {{ $question->quiz->title }}</a>
        <h1 class="qf-h2 mt-3">Edit question</h1>

        <form method="POST" action="{{ route('questions.update', $question) }}" class="qf-card qf-card-pad mt-6 space-y-5">
            @csrf
            @method('PUT')
            @include('questions._form')
            <div class="qf-actions pt-2">
                <button type="submit" class="qf-btn qf-btn-primary">Save changes</button>
                <a href="{{ route('quizzes.show', $question->quiz) }}" class="qf-btn qf-btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>