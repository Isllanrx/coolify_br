<div class="w-full">
    <form class="application-settings-form flex w-full flex-col gap-4" wire:submit="addToken">
        <x-forms.listbox required id="provider" :label="__('common.provider')" :live="true" :options="[
            ['value' => 'cloudflare', 'label' => 'Cloudflare'],
            ['value' => 'hetzner', 'label' => 'Hetzner DNS'],
            ['value' => 'digitalocean', 'label' => 'DigitalOcean DNS'],
            ['value' => 'doppler', 'label' => 'Doppler'],
            ['value' => 'infisical', 'label' => 'Infisical'],
            ['value' => 'vault', 'label' => 'HashiCorp Vault'],
        ]" />

        @if ($provider === 'infisical')
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input required id="name" :label="__('security.token_name')" :placeholder="__('security.production_secrets')" />
                <x-forms.input required id="metadata.client_id" :label="__('common.client_id')"
                    :placeholder="__('security.machine_identity_client_id')" />
                <x-forms.input required type="password" id="token" :label="__('common.client_secret')"
                    :placeholder="__('security.paste_the_machine_identity_client_secret')" />
                <x-forms.input required id="metadata.base_url" :label="__('common.base_url')"
                    placeholder="https://app.infisical.com"
                    :helper="__('security.use_the_url_of_your_self')" />
                <x-forms.input type="number" min="1" max="300" id="metadata.timeout" :label="__('security.request_timeout_optional')"
                    placeholder="10" :helper="__('security.seconds_to_wait_for_each_request')" />
            </div>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input required id="name" :label="__('security.token_name')"
                    placeholder="{{ in_array($provider, \App\Models\IntegrationToken::DNS_PROVIDERS, true) ? 'Production DNS' : 'Production secrets' }}" />
                <x-forms.input required type="password" id="token"
                    :label="$provider === 'vault' ? __('security.vault_token') : __('common.api_token')"
                    :placeholder="__('security.paste_the_provider_token')" />
            </div>
        @endif

        @if ($provider === 'vault')
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input required id="metadata.base_url" :label="__('common.base_url')"
                    placeholder="https://vault.example.com:8200" />
                <x-forms.input id="metadata.namespace" :label="__('security.namespace_optional')"
                    placeholder="admin/team-a" :helper="__('security.only_for_vault_enterprise_hcp_vault')" />
                <x-forms.input type="number" min="1" max="300" id="metadata.timeout" :label="__('security.request_timeout_optional')"
                    placeholder="10" :helper="__('security.seconds_to_wait_for_each_request')" />
            </div>
        @endif

        @if ($provider === 'cloudflare')
            <fieldset>
                <legend class="text-sm font-medium text-black dark:text-fg">{{ __('security.capabilities') }}</legend>
                <div class="mt-3 rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                    <x-forms.checkbox id="dns-capability" :label="__('common.dns')" domValue="dns" fullWidth
                        :disabled="in_array('tunnel', $capabilities, true)" wire:model.live="capabilities" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.manage_cloudflare_dns_records') }}
                    </p>
                    <x-forms.checkbox id="tunnel-capability" :label="__('common.cloudflare_tunnel')" domValue="tunnel" fullWidth
                        wire:model.live="capabilities" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.create_and_manage_tunnels_for_server') }}
                    </p>
                </div>
                @error('capabilities')
                    <span class="text-xs text-red-500">{{ $message }}</span>
                @enderror
            </fieldset>
        @elseif (in_array($provider, \App\Models\IntegrationToken::DNS_PROVIDERS, true))
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.capability_dns') }}</div>
                <p>{{ __('security.manage_provider_records', ['provider' => \App\Models\IntegrationToken::PROVIDER_NAMES[$provider] ?? $provider]) }}</p>
            </div>
        @endif

        @if (in_array($provider, \App\Models\IntegrationToken::DNS_PROVIDERS, true))
            <div class="rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                <x-forms.checkbox id="automatic-dns" :label="__('security.automatically_configure_dns')" fullWidth
                    wire:model.live="automaticDns" canGate="create" :canResource="\App\Models\IntegrationToken::class" />
                <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                    {{ __('security.create_dns_records_automatically_when_a') }}
                </p>
            </div>
            @if ($provider === 'cloudflare')
                <div class="rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                    <x-forms.checkbox id="proxied-dns" :label="__('security.proxy_dns_records_through_cloudflare')" fullWidth
                        wire:model.live="proxiedDns" canGate="create" :canResource="\App\Models\IntegrationToken::class" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.create_new_dns_records_with_the') }}
                    </p>
                </div>
            @endif
        @else
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.capability_secrets_read_only') }}</div>
                <p>{!! __('security.coolify_reads_secrets_from_this_provider', ['file' => '<code>.env</code>']) !!}</p>
            </div>
        @endif

        @if ($provider === 'cloudflare' && in_array('dns', $capabilities, true))
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.required_cloudflare_permissions') }}</div>
                <ul class="list-inside list-disc">
                    <li>{{ __('security.zone_dns_edit') }}</li>
                    <li>{{ __('security.zone_zone_read') }}</li>
                    @if (in_array('tunnel', $capabilities, true))
                        <li>{{ __('security.account_cloudflare_tunnel_edit') }}</li>
                    @endif
                </ul>
                <p>{{ __('security.limit_zone_resources_to_the_zones') }}</p>
                <a href="{{ \App\Models\IntegrationToken::cloudflareTokenTemplateUrl($capabilities) }}"
                    target="_blank" rel="noopener noreferrer"
                    class="button mt-2">
                    {{ __('security.create_token_at_cloudflare') }}
                    <x-external-link />
                </a>
            </div>
        @elseif (in_array($provider, \App\Models\IntegrationToken::DNS_PROVIDERS, true))
            <x-dns-provider-token-help :provider="$provider" button />
        @elseif ($provider === 'doppler')
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.recommended_doppler_token') }}</div>
                <p>Use a read-only <span class="font-medium">{{ __('security.service_token') }}</span> (dp.st.*). It is pinned to one
                    project and config. Create it in Doppler under Project &gt; Config &gt; Access.</p>
                <a href="https://dashboard.doppler.com?ref=coolify.io" target="_blank" rel="noopener noreferrer" class="button mt-2">
                    {{ __('security.open_doppler_dashboard') }}
                    <x-external-link />
                </a>
            </div>
        @elseif ($provider === 'infisical')
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.infisical_machine_identity') }}</div>
                <p>{{ __('security.create_a_machine_identity_with_universal') }}</p>
                <a href="https://app.infisical.com?ref=coolify.io" target="_blank" rel="noopener noreferrer" class="button mt-2">
                    {{ __('security.open_infisical_cloud') }}
                    <x-external-link />
                </a>
            </div>
        @elseif ($provider === 'vault')
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.vault_token') }}</div>
                <p>{{ __('security.use_a_token_with_read_access') }}</p>
                <a href="https://portal.cloud.hashicorp.com?ref=coolify.io" target="_blank" rel="noopener noreferrer" class="button mt-2">
                    {{ __('security.open_hcp_vault') }}
                    <x-external-link />
                </a>
            </div>
        @endif

        <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
            <x-forms.button type="submit" wire:target="addToken" isHighlighted>
                {{ __('security.validate_and_add') }}
            </x-forms.button>
        </div>
    </form>
</div>
