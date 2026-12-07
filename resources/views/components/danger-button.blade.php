<button {{ $attributes->merge(['type' => 'submit', 'class' => 'qf-btn qf-btn-danger']) }}>
    {{ $slot }}
</button>