@php
    $label = 'text-sm font-medium text-neutral-950 dark:text-fg';
    $muted = 'text-xs text-neutral-500 dark:text-fg-dim';
@endphp

<div>
    <x-application.settings-section id="post-quantum-section" :title="__('common.post_quantum_readiness')"
        helper="Post quantum cryptography stays safe against future quantum computers.<br><br>The key exchange matters now, because recorded traffic could be decrypted later. The certificate matters only once such a computer exists.">
        <div class="overflow-x-auto">
            <div class="grid min-w-[44rem] grid-cols-[10rem_13rem_12rem_minmax(0,1fr)] items-start gap-x-6 gap-y-3"
                wire:init="checkDomains"
                x-data="{
                    browser: (() => {
                        for (const [name, pattern, minimum] of [
                            ['Firefox', /Android.*Firefox\/(\d+)/, 145],
                            ['Firefox', /Firefox\/(\d+)/, 132],
                            ['Edge', /Edg\/(\d+)/, 131],
                            ['Chrome', /Chrome\/(\d+)/, 131],
                            ['Safari', /Version\/(\d+)[\d.]* (Mobile\/\S+ )?Safari/, 26],
                        ]) {
                            const version = navigator.userAgent.match(pattern)?.[1];
                            if (version) return { name: `${name} ${version}`, postQuantum: Number(version) >= minimum };
                        }
                        return { name: 'Unknown', postQuantum: null };
                    })(),
                }">
                <span></span>
                <span class="{{ $muted }} flex items-center gap-1">
                    {{ __('common.key_exchange') }}
                    <x-helper :helper="__('application.agrees_on_the_keys_that_encrypt')" />
                </span>
                <span class="{{ $muted }} flex items-center gap-1">
                    {{ __('application.certificate') }}
                    <x-helper :helper="__('application.proves_that_the_domain_is_yours')" />
                </span>
                <span class="{{ $muted }} flex items-center gap-1">
                    {{ __('application.tls') }}
                    <x-helper :helper="__('application.modern_means_tls_1_2_or')" />
                </span>

                <div class="min-w-0">
                    <p class="{{ $label }}">{{ __('application.your_browser') }}</p>
                    <p class="{{ $muted }}" x-text="browser.name"></p>
                </div>
                <div class="min-w-0">
                    <template x-if="browser.postQuantum === true"><x-post-quantum-algorithm name="X25519MLKEM768" /></template>
                    <template x-if="browser.postQuantum === false"><x-post-quantum-algorithm name="X25519" /></template>
                    <template x-if="browser.postQuantum === null"><x-post-quantum-algorithm /></template>
                </div>
                <span class="{{ $muted }}">—</span>
                <span class="{{ $muted }}">—</span>

                @if ($proxy)
                    <div class="min-w-0">
                        <p class="{{ $label }}">{{ __('common.proxy') }}</p>
                        <p class="{{ $muted }} truncate">{{ $proxy }}</p>
                    </div>
                    <div class="flex min-w-0 items-center gap-2">
                        <x-post-quantum-algorithm :name="match ($server->proxySupportsPostQuantumTls()) { true => 'X25519MLKEM768', false => 'X25519', null => null }" />
                        @if ($server->proxySupportsPostQuantumTls() === false)
                            <a class="{{ $muted }} underline" href="{{ route('server.proxy', ['server_uuid' => $server->uuid]) }}" {{ wireNavigate() }}>{{ __('common.update') }}</a>
                        @endif
                    </div>
                    <span class="{{ $muted }}">—</span>
                    <span class="{{ $muted }}">—</span>
                @endif

                <div class="{{ $muted }} col-span-4 mt-3 flex items-center gap-1 border-t border-neutral-200 pt-5 font-medium dark:border-white/[0.08]">
                    {{ __('common.domains') }}
                    <x-helper :helper="__('application.checked_from_coolify_with_the_cloudflare')" />
                </div>

                @if ($domains === null)
                    <p class="{{ $muted }} col-span-4">{{ __('application.checking_the_domains') }}</p>
                @else
                    @forelse ($domains as $domain => $hops)
                        <p class="{{ $label }} {{ $hops === null ? '' : 'col-span-4' }} truncate" wire:key="post-quantum-domain-{{ $domain }}">{{ $domain }}</p>
                        @if ($hops === null)
                            <span class="{{ $muted }} col-span-3 leading-5">{{ __('application.no_https') }}</span>
                        @else
                            @foreach ($hops as $hop)
                                <span class="{{ $muted }} pl-3 leading-5">{{ $hop['from'] }} → {{ $hop['to'] }}</span>
                                @if ($hop['error'])
                                    <span class="{{ $muted }} col-span-3 leading-5">{{ $hop['error'] }}</span>
                                @else
                                    @php
                                        $tlsIssues = array_filter([$hop['old_tls'] ? "{$hop['old_tls']} accepted" : null, $hop['rsa_key_exchange'] ? 'no forward secrecy' : null]);
                                    @endphp
                                    <x-post-quantum-algorithm :name="$hop['key_exchange']" />
                                    <div class="flex min-w-0 flex-col items-start">
                                        <x-post-quantum-algorithm :name="$hop['certificate']" type="certificate" />
                                        @if ($hop['ca'])
                                            <p class="{{ $muted }} font-mono">CA {{ $hop['ca'] }}</p>
                                        @endif
                                    </div>
                                    <span class="flex min-w-0 flex-wrap items-center gap-x-2">
                                        <x-status-badge :label="$tlsIssues ? 'Outdated' : 'Modern'" :type="$tlsIssues ? 'warning' : 'success'" />
                                        <span class="{{ $muted }}">{{ $tlsIssues ? ucfirst(implode(', ', $tlsIssues)) : 'TLS 1.2+' }}</span>
                                    </span>
                                @endif
                            @endforeach
                        @endif
                    @empty
                        <p class="{{ $muted }} col-span-4">{{ __('application.no_domains') }}</p>
                    @endforelse
                @endif
            </div>
        </div>

        <p class="mt-5 text-[13px] leading-5 text-neutral-600 dark:text-fg-dim">
            {{ __('application.lets_encrypt_plans_post_quantum_certificates') }}
            <a class="font-medium underline" href="https://coolify.io/docs/core/security/post-quantum" target="_blank">{{ __('application.learn_how_to_fix_each_check') }}</a>
        </p>
    </x-application.settings-section>
</div>
