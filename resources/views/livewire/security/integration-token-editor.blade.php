<div class="w-full">
    <form class="application-settings-form flex w-full flex-col gap-4" wire:submit="save">
        <div class="grid gap-4 lg:grid-cols-2">
            <x-forms.input required id="name" :label="__('security.token_name')" />
            <x-forms.input readonly :label="__('common.provider')" value="{{ $integrationToken->providerName() }}" />
            <div class="lg:col-span-2">
                <x-forms.input type="password" id="newToken"
                    :label="$integrationToken->provider === 'infisical' ? __('security.new_client_secret') : __('security.new_api_token')"
                    :placeholder="__('security.leave_blank_to_keep_the_current')"
                    helper="{{ match ($integrationToken->provider) {
                        'infisical' => __('security.paste_a_replacement_client_secret_to'),
                        'vault' => __('security.paste_a_replacement_token_to_rotate_this'),
                        default => __('security.paste_a_replacement_token_to_rotate'),
                    } }}" />
            </div>
        </div>

        @if ($integrationToken->provider === 'infisical')
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input required id="metadata.base_url" :label="__('common.base_url')"
                    placeholder="https://app.infisical.com" />
                <x-forms.input required id="metadata.client_id" :label="__('common.client_id')" />
                <x-forms.input type="number" min="1" max="300" id="metadata.timeout" :label="__('security.request_timeout_optional')"
                    placeholder="10" :helper="__('security.seconds_to_wait_for_each_request')" />
            </div>
        @elseif ($integrationToken->provider === 'vault')
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input required id="metadata.base_url" :label="__('common.base_url')"
                    placeholder="https://vault.example.com:8200" />
                <x-forms.input id="metadata.namespace" :label="__('security.namespace_optional')" />
                <x-forms.input type="number" min="1" max="300" id="metadata.timeout" :label="__('security.request_timeout_optional')"
                    placeholder="10" :helper="__('security.seconds_to_wait_for_each_request')" />
            </div>
        @endif

        @if ($integrationToken->provider === 'cloudflare')
            <fieldset>
                <legend class="text-sm font-medium text-black dark:text-fg">{{ __('security.capabilities') }}</legend>
                <div class="mt-3 rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                    <x-forms.checkbox id="edit-dns-capability" :label="__('common.dns')" domValue="dns" fullWidth
                        :disabled="in_array('tunnel', $capabilities, true)" wire:model.live="capabilities" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.manage_cloudflare_dns_records') }}
                    </p>
                    <x-forms.checkbox id="edit-tunnel-capability" :label="__('common.cloudflare_tunnel')" domValue="tunnel" fullWidth
                        wire:model.live="capabilities" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.create_and_manage_tunnels_for_server') }}
                    </p>
                </div>
                @error('capabilities')
                    <span class="text-xs text-red-500">{{ $message }}</span>
                @enderror
            </fieldset>
        @elseif ($integrationToken->isDnsProvider())
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.capability_dns') }}</div>
                <p>{{ __('security.manage_provider_records', ['provider' => \App\Models\IntegrationToken::PROVIDER_NAMES[$integrationToken->provider] ?? $integrationToken->provider]) }}</p>
            </div>
        @endif

        @if ($integrationToken->isDnsProvider())
            <div class="rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                <x-forms.checkbox id="edit-automatic-dns" :label="__('security.automatically_configure_dns')" fullWidth
                    wire:model.live="automaticDns" canGate="update" :canResource="$integrationToken" />
                <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                    {{ __('security.create_dns_records_automatically_when_a') }}
                </p>
            </div>
            @if ($integrationToken->provider === 'cloudflare')
                <div class="rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                    <x-forms.checkbox id="edit-proxied-dns" :label="__('security.proxy_dns_records_through_cloudflare')" fullWidth
                        wire:model.live="proxiedDns" canGate="update" :canResource="$integrationToken" />
                    <p class="px-2.5 pb-2 text-[11px] text-neutral-500 dark:text-fg-dim">
                        {{ __('security.create_new_dns_records_with_the') }}
                    </p>
                </div>
            @endif
        @else
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.capability_secrets_read_only') }}</div>
                <p>{{ __('security.coolify_reads_secrets_from_this_provider_at') }}</p>
            </div>
        @endif

        @if ($integrationToken->provider === 'cloudflare' && in_array('dns', $capabilities, true))
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[11px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.025] dark:text-fg-dim">
                <div class="font-medium text-black dark:text-fg">{{ __('security.required_cloudflare_permissions') }}</div>
                <ul class="list-inside list-disc">
                    <li>{{ __('security.zone_dns_edit') }}</li>
                    <li>{{ __('security.zone_zone_read') }}</li>
                    @if (in_array('tunnel', $capabilities, true))
                        <li>{{ __('security.account_cloudflare_tunnel_edit') }}</li>
                    @endif
                </ul>
                <a href="{{ \App\Models\IntegrationToken::cloudflareTokenTemplateUrl($capabilities) }}"
                    target="_blank" rel="noopener noreferrer"
                    class="font-medium text-coollabs hover:underline dark:text-brand-light">
                    {{ __('security.create_a_replacement_token_in_cloudflare') }}
                </a>
            </div>
        @elseif ($integrationToken->isDnsProvider())
            <x-dns-provider-token-help :provider="$integrationToken->provider" />
        @endif

        @if ($integrationToken->isDnsProvider() && in_array('dns', $capabilities, true))
            <div class="rounded-lg border border-neutral-200 dark:border-white/[0.08]">
                <div class="flex items-center justify-between gap-3 p-3">
                    <div class="text-xs text-neutral-600 dark:text-fg-dim">
                        <div class="font-medium text-black dark:text-fg">{{ __('security.domains_this_token_can_manage') }}</div>
                        <div>{{ $zoneCount === 1 ? __('security.count_accessible_zone', ['count' => $zoneCount]) : __('security.count_accessible_zones', ['count' => $zoneCount]) }}</div>
                    @if (data_get($integrationToken->metadata, 'zones_synced_at'))
                        <div>{{ __('security.last_refreshed_time', ['time' => \Carbon\Carbon::parse(data_get($integrationToken->metadata, 'zones_synced_at'))->diffForHumans()]) }}</div>
                    @endif
                    </div>
                    <x-forms.button type="button" wire:click="refreshZones" wire:target="refreshZones"
                        canGate="update" :canResource="$integrationToken">{{ __('security.refresh_zones') }}</x-forms.button>
                </div>
                @if ($zones !== [])
                    <div class="max-h-48 overflow-y-auto border-t border-neutral-200 dark:border-white/[0.08]">
                        @foreach ($zones as $zone)
                            <div wire:key="integration-token-zone-{{ $zone['id'] }}"
                                class="flex items-center justify-between gap-3 border-b border-neutral-200 px-3 py-2.5 last:border-b-0 dark:border-white/[0.08]">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-black dark:text-fg">{{ $zone['name'] }}</div>
                                    @if ($zone['account_name'])
                                        <div class="truncate text-[11px] text-neutral-500 dark:text-fg-dim">{{ $zone['account_name'] }}</div>
                                    @endif
                                </div>
                                @if ($zone['managed_records_count'] > 0)
                                    <div class="shrink-0 text-[11px] text-neutral-500 dark:text-fg-dim">
                                        {{ $zone['managed_records_count'] === 1 ? __('security.count_managed_record', ['count' => $zone['managed_records_count']]) : __('security.count_managed_records', ['count' => $zone['managed_records_count']]) }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="flex items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
            <x-modal-confirmation :title="__('security.delete_integration_token')" isErrorButton :buttonTitle="__('common.delete')"
                submitAction="delete" :actions="[__('security.this_integration_token_will_be_permanently')]"
                confirmationText="{{ $integrationToken->name }}" :confirmWithPassword="false"
                :step2ButtonText="__('security.delete_token')" />
            <x-forms.button type="submit" wire:target="save" isHighlighted>
                {{ __('security.validate_and_save') }}
            </x-forms.button>
        </div>
    </form>
</div>
