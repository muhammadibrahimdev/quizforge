<x-app-layout>
    <div class="qf-container py-8">
        <a href="{{ route('quizzes.index') }}" class="qf-link text-sm">My quizzes</a>
        <h1 class="qf-h2 mt-3">New quiz</h1>
        <p class="qf-muted mt-1">Start with the basics. You add questions on the next screen, by hand or with AI.</p>

        <form method="POST" action="{{ route('quizzes.store') }}" class="qf-card qf-card-pad mt-6 space-y-5">
            @csrf
            @include('quizzes._form')
            <div class="qf-actions pt-2">
                <button type="submit" class="qf-btn qf-btn-primary">Create quiz</button>
                <a href="{{ route('quizzes.index') }}" class="qf-btn qf-btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>