<button {{ $attributes->merge(['type' => 'submit', 'class' => 'qf-btn qf-btn-primary']) }}>
    {{ $slot }}
</button>