<x-guest-layout>
    <form method="POST" action="{{ route('join.goto') }}">
        @csrf
        <x-input-label for="code" value="Enter quiz code" />
        <x-text-input id="code" name="code" class="block mt-1 w-full uppercase tracking-widest" required autofocus />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
        <div class="mt-4"><x-primary-button>Continue</x-primary-button></div>
    </form>
</x-guest-layout>