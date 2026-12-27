@props(['version'])

<p class="mt-2 border-t border-current/15 pt-2">
    <span class="font-semibold">{{ __('server.post_quantum_ready') }}</span> {{ $version }} adds the key exchange
    <span class="font-mono">{{ __('server.x25519mlkem768') }}</span>, so HTTPS traffic recorded today cannot be decrypted later with a
    quantum computer.
</p>
