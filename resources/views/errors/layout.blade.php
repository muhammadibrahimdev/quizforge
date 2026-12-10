<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="qf-body">
    <div class="qf-guest-wrap">
        <a href="/" aria-label="QuizForge home"><x-application-logo /></a>

        <div class="qf-card qf-card-raised qf-guest-card text-center">
            <div class="qf-code" aria-label="Error {{ trim($__env->yieldContent('code')) }}">
                @foreach (str_split(trim($__env->yieldContent('code'))) as $char)
                    <span class="qf-code-tile">{{ $char }}</span>
                @endforeach
            </div>

            <h1 class="qf-h2 mt-6">@yield('title')</h1>
            <p class="qf-muted mt-3">@yield('message')</p>

            <div class="qf-actions mt-6" style="justify-content: center">
                <a href="/" class="qf-btn qf-btn-primary">Go to home</a>
                <a href="{{ route('join.code') }}" class="qf-btn qf-btn-ghost">Join a quiz</a>
            </div>
        </div>
    </div>
</body>
</html>