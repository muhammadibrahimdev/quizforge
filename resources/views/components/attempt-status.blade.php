@props(['attempt'])

@php
    $map = [
        'joined'         => ['Waiting', 'qf-badge-draft'],
        'in_progress'    => ['Attempting', 'qf-badge-running'],
        'submitted'      => ['Submitted', 'qf-badge-ended'],
        'auto_submitted' => ['Auto-submitted', 'qf-badge-lobby'],
        'missed'         => ['Did not start', 'qf-badge-draft'],
    ];
    [$label, $class] = $map[$attempt->status] ?? [ucfirst($attempt->status), 'qf-badge-draft'];
@endphp

<span class="qf-badge {{ $class }}">{{ $label }}</span>