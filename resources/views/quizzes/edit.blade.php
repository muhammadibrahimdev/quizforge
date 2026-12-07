<x-app-layout>
    <div class="qf-container py-8">
        <a href="{{ route('quizzes.show', $quiz) }}" class="qf-link text-sm">Back to quiz</a>
        <h1 class="qf-h2 mt-3">Edit quiz details</h1>

        <form method="POST" action="{{ route('quizzes.update', $quiz) }}" class="qf-card qf-card-pad mt-6 space-y-5">
            @csrf
            @method('PUT')
            @include('quizzes._form')
            <div class="qf-actions pt-2">
                <button type="submit" class="qf-btn qf-btn-primary">Save changes</button>
                <a href="{{ route('quizzes.show', $quiz) }}" class="qf-btn qf-btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>