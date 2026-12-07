<nav class="qf-nav">
    <div class="qf-nav-inner">
        <a href="{{ route('dashboard') }}" aria-label="QuizForge dashboard"><x-application-logo /></a>

        <div class="qf-nav-links">
            <a href="{{ route('dashboard') }}" class="qf-navlink {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Dashboard</a>
            <a href="{{ route('quizzes.index') }}" class="qf-navlink {{ request()->routeIs('quizzes.*', 'questions.*', 'results.*') ? 'is-active' : '' }}">My quizzes</a>
        </div>

        <div class="qf-nav-right">
            <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary qf-btn-sm">New quiz</a>

            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button type="button" class="qf-avatar" aria-label="Account menu">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</button>
                </x-slot>

                <x-slot name="content">
                    <div class="px-4 py-2" style="border-bottom: 2px solid var(--qf-line)">
                        <div class="font-bold text-sm">{{ Auth::user()->name }}</div>
                        <div class="text-xs qf-muted">{{ Auth::user()->email }}</div>
                    </div>
                    <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Log out</x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>

    <div class="qf-nav-mobile">
        <a href="{{ route('dashboard') }}" class="qf-navlink {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Dashboard</a>
        <a href="{{ route('quizzes.index') }}" class="qf-navlink {{ request()->routeIs('quizzes.*', 'questions.*', 'results.*') ? 'is-active' : '' }}">My quizzes</a>
    </div>
</nav>