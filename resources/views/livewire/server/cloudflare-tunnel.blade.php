<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('common.cloudflare_tunnel') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="cloudflare-tunnel" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            <x-application.settings-section id="server-cloudflare-overview-section" :title="__('common.cloudflare_tunnel')"
                :helper="__('server.proxy_ssh_traffic_through_cloudflare_so')">
                <x-slot:actions>
                    @if ($isCloudflareTunnelsEnabled && auth()->user()->can('update', $server))
                        <x-forms.button wire:click="updateCloudflareTunnel">{{ __('server.update_cloudflare_tunnel') }}</x-forms.button>
                        <x-process-dialog @cloudflare-tunnel-update-started.window="processDialogOpen = true"
                            closeWithX size="xl">
                            <x-slot:title>{{ __('server.cloudflare_tunnel_update_logs') }}</x-slot:title>
                            <x-slot:content>
                                <livewire:activity-monitor fullHeight />
                            </x-slot:content>
                        </x-process-dialog>
                    @endif
                    @if (!$isCloudflareTunnelsEnabled)
                        <a class="button" href="https://coolify.io/docs/knowledge-base/cloudflare/tunnels/server-ssh"
                            target="_blank">
                            {{ __('common.documentation_2') }}
                            <x-external-link />
                        </a>
                    @endif
                    @if (!$isCloudflareTunnelsEnabled && $server->isFunctional() && auth()->user()->can('update', $server))
                        <x-modal-confirmation :title="__('server.confirm_manual_cloudflare_tunnel_configuration')"
                            :buttonTitle="__('server.i_configured_the_tunnel_manually')"
                            submitAction="manualCloudflareConfig" :actions="[
                                __('server.cloudflare_and_cloudflared_have_already_been'),
                                __('server.an_incomplete_setup_can_make_the'),
                            ]" :confirmationText="__('server.i_manually_configured_cloudflare_tunnel')"
                            :confirmationLabel="__('server.type_the_confirmation_text_to_continue')"
                            :shortConfirmationLabel="__('common.confirmation_text')" />
                    @endif
                    @if ($isCloudflareTunnelsEnabled)
                        <x-status-badge :status="__('common.enabled')" type="success" />
                    @endif
                </x-slot:actions>

                @if ($isCloudflareTunnelsEnabled)
                    @if (filled($server->settings->cloudflare_tunnel_id))
                        <p class="mb-4 text-sm leading-6 text-neutral-600 dark:text-fg-dim">
                            {!! __('server.coolify_manages_this_tunnel_through_the', ['name' => '<code>'.e(\App\Services\CloudflareTunnelService::tunnelName($server)).'</code>']) !!}
                        </p>
                    @endif
                    <x-callout type="warning" :title="__('server.disabling_the_tunnel_can_interrupt_server')">
                        {{ __('server.the_server_ip_must_be_restored') }}
                    </x-callout>
                    @can('update', $server)
                        <div class="mt-4">
                            <x-modal-confirmation :title="__('server.disable_cloudflare_tunnel_3')"
                                :buttonTitle="__('server.disable_cloudflare_tunnel_2')" isErrorButton
                                submitAction="toggleCloudflareTunnels" :actions="array_merge(
                                    [__('server.cloudflare_tunnel_will_be_disabled_for')],
                                    filled($server->settings->cloudflare_tunnel_id)
                                        ? [__('server.the_cloudflare_tunnel_and_the_dns')]
                                        : [],
                                    $server->ip_previous
                                        ? [__('server.the_server_ip_address_will_be')]
                                        : [
                                            __('server.you_must_manually_restore_the_direct'),
                                            __('server.the_server_may_become_inaccessible_until'),
                                        ],
                                )"
                                :confirmationText="__('server.disable_cloudflare_tunnel')"
                                :confirmationLabel="__('server.type_the_confirmation_text_to_disable')"
                                :shortConfirmationLabel="__('common.confirmation_text')" />
                        </div>
                    @endcan
                @elseif (!$server->isFunctional())
                    <x-callout type="info" :title="__('server.validate_the_server_for_automated_setup')">
                        {{ __('server.automated_configuration_requires_a_validated_server') }}
                        <button type="button" wire:click="manualCloudflareConfig" class="font-medium underline">
                            {{ __('server.mark_a_manual_configuration_as_complete') }}
                        </button>.
                    </x-callout>
                @else
                    @cannot('update', $server)
                        <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                            {{ __('server.you_do_not_have_permission_to') }}
                        </x-callout>
                    @else
                        <x-process-dialog @automated.window="processDialogOpen = true" closeWithX size="xl">
                            <x-slot:title>{{ __('server.cloudflare_tunnel_configuration_logs') }}</x-slot:title>
                            <x-slot:content>
                                <livewire:activity-monitor fullHeight />
                            </x-slot:content>
                        </x-process-dialog>

                        @if ($tunnelTokens->isEmpty())
                            <x-callout type="info" :title="__('server.no_cloudflare_token_can_manage_tunnels')">
                                @if ($hasCloudflareTokens)
                                    {{ __('server.enable_the_cloudflare_tunnel_capability_on') }}
                                @else
                                    {{ __('server.add_a_cloudflare_token_with_the') }}
                                @endif
                                in
                                <a href="{{ route('security.integration-tokens') }}" class="font-medium underline"
                                    {{ wireNavigate() }}>{{ __('common.integration_tokens') }}</a>.
                                The token needs Account - Cloudflare Tunnel - Edit, Zone - DNS - Edit, and Zone - Zone - Read.
                            </x-callout>
                            @can('create', App\Models\IntegrationToken::class)
                                <div class="mt-4">
                                    <x-modal-input :title="__('common.new_integration_token')">
                                        <x-slot:content>
                                            <button type="button" class="button button-highlighted">
                                                <x-reicon name="plus" class="size-3.5" />
                                                {{ __('server.add_cloudflare_token') }}
                                            </button>
                                        </x-slot:content>
                                        <livewire:security.integration-token-form :modal_mode="true"
                                            :capabilities="['dns', 'tunnel']" wire:key="new-cloudflare-tunnel-token" />
                                    </x-modal-input>
                                </div>
                            @endcan
                        @else
                            <form wire:submit="apiCloudflareConfig">
                                <div class="grid gap-4 lg:grid-cols-2">
                                    <x-forms.listbox id="cloudflare_integration_token_id" :label="__('server.cloudflare_token')"
                                        required :placeholder="__('server.select_a_token')"
                                        :options="$tunnelTokens->map(fn ($token) => ['value' => $token->id, 'label' => $token->name])->all()" />
                                    <x-forms.input id="api_ssh_domain" :label="__('server.ssh_hostname')" required
                                        placeholder="ssh.example.com"
                                        :helper="__('server.a_hostname_in_a_zone_of', ['port' => $server->port])" />
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <x-forms.button type="submit" isHighlighted>{{ __('server.set_up_tunnel') }}</x-forms.button>
                                </div>
                            </form>
                            @if ($dnsConflict)
                                <div class="mt-4">
                                    <x-callout type="warning" :title="__('server.a_dns_record_already_exists')">
                                        {{ $dnsConflict['hostname'] }} {{ __('server.already_points_to') }} {{ $dnsConflict['current'] }}.
                                        Replace it with the tunnel record to continue.
                                    </x-callout>
                                    <div class="mt-4">
                                        <x-modal-confirmation :title="__('server.replace_dns_record_2')" :buttonTitle="__('server.replace_dns_record')"
                                            submitAction="replaceDnsAndConfigure" :actions="[
                                                __('server.the_dns_record_of_hostname_will', ['hostname' => $dnsConflict['hostname']]),
                                                __('server.traffic_that_uses_the_current_record'),
                                            ]" :confirmWithText="false" :confirmWithPassword="false" />
                                    </div>
                                </div>
                            @endif
                        @endif

                        <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                            <x-forms.collapsible :title="__('server.use_an_existing_tunnel_with_its')">
                                <p class="text-sm leading-6 text-neutral-600 dark:text-fg-dim">
                                    {{ __('server.for_a_tunnel_you_created_in') }}
                                </p>
                                <form class="mt-4" @submit.prevent="$wire.dispatch('automatedCloudflareConfig')">
                                    <div class="grid gap-4 lg:grid-cols-2">
                                        <x-forms.input id="cloudflare_token" required :label="__('server.tunnel_token')" type="password"
                                            :helper="__('server.the_token_of_the_tunnel_connector')" />
                                        <x-forms.input id="ssh_domain" :label="__('server.ssh_domain')" required
                                            :helper="__('server.the_public_hostname_of_the_tunnel')" />
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <x-forms.button type="submit">{{ __('server.configure_tunnel') }}</x-forms.button>
                                    </div>
                                </form>
                            </x-forms.collapsible>
                        </div>
                    @endcannot
                @endif
            </x-application.settings-section>

            @if (!$isCloudflareTunnelsEnabled && $server->isFunctional())
                @script
                    <script>
                        $wire.$on('automatedCloudflareConfig', () => {
                            window.dispatchEvent(new CustomEvent('automated'));
                            $wire.$call('automatedCloudflareConfig');
                        });
                    </script>
                @endscript
            @endif
        </div>
    </div>
</div>
