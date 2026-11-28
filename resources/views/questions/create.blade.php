<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Add question to "{{ $quiz->title }}"</h2></x-slot>
    <div class="py-8 max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <form method="POST" action="{{ route('quizzes.questions.store', $quiz) }}">
                @csrf
                @include('questions._form')
                <div class="mt-6"><x-primary-button>Save question</x-primary-button></div>
            </form>
        </div>
    </div>
</x-app-layout>