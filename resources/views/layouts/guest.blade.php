@props(['wide' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="qf-body">
    <div class="qf-guest-wrap">
        <a href="/" aria-label="QuizForge home"><x-application-logo /></a>

        <div class="qf-card qf-card-raised qf-guest-card {{ $wide ? 'is-wide' : '' }}">
            {{ $slot }}
        </div>
    </div>
</body>
</html>