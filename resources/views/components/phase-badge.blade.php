@props(['quiz'])

@php
    $map = [
        'draft'   => ['Draft', 'qf-badge-draft'],
        'lobby'   => ['Lobby open', 'qf-badge-lobby'],
        'running' => ['Running', 'qf-badge-running'],
        'ended'   => ['Ended', 'qf-badge-ended'],
    ];
    [$label, $class] = $map[$quiz->phase()];
@endphp

<span class="qf-badge {{ $class }}">{{ $label }}</span>