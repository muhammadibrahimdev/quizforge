<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('layouts.partials.head')
</head>

<body class="qf-body">
    <header class="qf-container flex items-center justify-between py-5">
        <a href="/" aria-label="QuizForge home"><x-application-logo /></a>
        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="qf-btn qf-btn-ghost qf-btn-sm">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="qf-navlink">Log in</a>
                <a href="{{ route('register') }}" class="qf-btn qf-btn-primary qf-btn-sm">Sign up</a>
            @endauth
        </div>
    </header>

    <main class="qf-container">
        <section class="qf-hero">
            <div>
                <h1 class="qf-h1">Make a quiz in a minute. Run it in class today.</h1>
                <p class="qf-hero-lead mt-5">
                    Describe your topic and QuizForge writes the questions. Share a code, and students join from any
                    phone or lab PC. Answers are marked as they finish.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('quizzes.create') }}" class="qf-btn qf-btn-primary">New quiz</a>
                    @else
                        <a href="{{ route('register') }}" class="qf-btn qf-btn-primary">Create your first quiz</a>
                        <a href="{{ route('login') }}" class="qf-btn qf-btn-ghost">Log in</a>
                    @endauth
                </div>
            </div>

            <div class="qf-card qf-card-raised qf-card-pad">
                <h2 class="qf-h3">Joining a quiz?</h2>
                <p class="qf-muted mt-1">Your teacher shares a code that looks like this.</p>
                <div class="qf-code mt-4" aria-hidden="true">
                    @foreach (str_split('K7M2QX') as $char)
                        <span class="qf-code-tile">{{ $char }}</span>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('join.goto') }}" class="mt-6">
                    @csrf
                    <label for="code" class="qf-label">Quiz code</label>
                    <input id="code" name="code" type="text" maxlength="8" autocomplete="off"
                        autocapitalize="characters" placeholder="Type your code" class="qf-input qf-join-input"
                        required>
                    <button type="submit" class="qf-btn qf-btn-dark mt-3 w-full">Join quiz</button>
                </form>
            </div>
        </section>

        <section class="pb-14">
            <h2 class="qf-h2">How it works</h2>
            <div class="qf-steps mt-6">
                <div class="qf-card qf-card-pad">
                    <div class="qf-step-n">1</div>
                    <h3 class="qf-h3">Describe the topic</h3>
                    <p class="qf-muted mt-2">Type a prompt, or add questions by hand. MCQ, true/false and short answers
                        all work.</p>
                </div>
                <div class="qf-card qf-card-pad">
                    <div class="qf-step-n">2</div>
                    <h3 class="qf-h3">Share the code</h3>
                    <p class="qf-muted mt-2">Students scan the QR code or type the code. They don't need accounts.</p>
                </div>
                <div class="qf-card qf-card-pad">
                    <div class="qf-step-n">3</div>
                    <h3 class="qf-h3">Read the results</h3>
                    <p class="qf-muted mt-2">Scores appear as students finish, along with a log of anyone who left the
                        quiz screen.</p>
                </div>
            </div>
        </section>

        <section class="pb-16">
            <h2 class="qf-h2">Built to keep quizzes fair</h2>
            <p class="qf-muted mt-3" style="max-width: 36rem">
                Students take the quiz in fullscreen. Leaving the screen is recorded, and leaving again submits the
                quiz. You can review every event in the results.
            </p>
            <div class="qf-pills mt-5">
                <span class="qf-pill">Fullscreen quiz screen</span>
                <span class="qf-pill">Tab switches recorded</span>
                <span class="qf-pill">Shuffled for every student</span>
                <span class="qf-pill">No going back</span>
            </div>
        </section>
    </main>

    <footer class="qf-container py-10 text-sm qf-muted">QuizForge, a Quiz builder platfoorm for teachers and students.<<
            /footer>
</body>

</html>