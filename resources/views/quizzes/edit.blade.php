<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Edit quiz</h2></x-slot>
    <div class="py-8 max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <form method="POST" action="{{ route('quizzes.update', $quiz) }}">
                @csrf
                @method('PUT')
                @include('quizzes._form')
                <div class="mt-6"><x-primary-button>Save changes</x-primary-button></div>
            </form>
        </div>
    </div>
</x-app-layout>
