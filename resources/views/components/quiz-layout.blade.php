<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="qf-body">
    <div class="qf-quiz-wrap">{{ $slot }}</div>
</body>
</html>