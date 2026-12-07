@if (session('status'))
    <div class="qf-alert qf-alert-success" role="status">{{ session('status') }}</div>
@endif
@foreach (['publish', 'ai', 'marks'] as $key)
    @error($key)
        <div class="qf-alert qf-alert-error" role="alert">{{ $message }}</div>
    @enderror
@endforeach