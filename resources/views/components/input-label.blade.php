@props(['value'])

<label {{ $attributes->merge(['class' => 'qf-label']) }}>{{ $value ?? $slot }}</label>