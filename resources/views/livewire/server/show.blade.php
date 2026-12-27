<div x-data
    x-init="@if ($server->hetzner_server_id && $server->cloudProviderToken && !$hetznerServerStatus) $wire.checkHetznerServerStatus(); @endif @if ($server->vultr_instance_id && $server->cloudProviderToken) $wire.checkVultrInstanceStatus(); @endif @if ($server->digitalocean_droplet_id && $server->cloudProviderToken && !$digitalOceanDropletStatus) $wire.checkDigitalOceanDropletStatus(); @endif @if ($server->hostinger_virtual_machine_id && $server->cloudProviderToken && !$hostingerVirtualMachineStatus) $wire.checkHostingerVirtualMachineStatus(); @endif">
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(24) }} | {{ __('common.server') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="general" />
        <div class="w-full min-w-0">
            {{-- Outside the layout switch, so that the localhost server shows it too. --}}
            @if (filled($server->settings->ssh_host_key_pending))
                <x-callout type="danger" :title="__('server.the_ssh_host_key_of_this')" class="mb-4">
                    {{ __('server.the_server_sent_a_host_key') }}
                    <a href="{{ route('server.security', ['server_uuid' => $server->uuid]).'#server-host-key-section' }}" {{ wireNavigate() }}
                        class="underline">{{ __('common.security') }}</a> page.
                </x-callout>
            @endif
            @if ($server->isLocalhost())
                @include('livewire.server.partials.localhost-general')
            @else
                @php
                    $provider = match (true) {
                        filled($server->hetzner_server_id) => 'Hetzner',
                        filled($server->digitalocean_droplet_id) => 'DigitalOcean',
                        filled($server->vultr_instance_id) => 'Vultr',
                        filled($server->hostinger_virtual_machine_id) => 'Hostinger',
                        default => null,
                    };
                    $providerStatus = match ($provider) {
                        'Hetzner' => $hetznerServerStatus,
                        'DigitalOcean' => $digitalOceanDropletStatus,
                        'Vultr' => $vultrInstanceStatus,
                        'Hostinger' => $hostingerVirtualMachineStatus,
                        default => null,
                    };
                    $canRefreshProvider = $provider && $server->cloudProviderToken && ! $server->isTransferredAway();
                    $providerStatusType = match (true) {
                        in_array($providerStatus, ['running', 'active']) => 'success',
                        in_array($providerStatus, ['starting', 'initializing', 'pending', 'new', 'initial', 'creating', 'unsuspending', 'recreating', 'restoring']) => 'warning',
                        in_array($providerStatus, ['off', 'stopped', 'suspended', 'archive', 'deleted', 'destroyed', 'error']) => 'error',
                        default => 'neutral',
                    };
                    $hasLinkableCloudProviders = (!$server->hetzner_server_id && $availableHetznerTokens->isNotEmpty())
                        || (!$server->vultr_instance_id && $availableVultrTokens->isNotEmpty())
                        || (!$server->digitalocean_droplet_id && $availableDigitalOceanTokens->isNotEmpty())
                        || (!$server->hostinger_virtual_machine_id && $availableHostingerTokens->isNotEmpty());
                    $hetznerMatch = $matchedHetznerServer
                        ? [
                            'name' => $matchedHetznerServer['name'] ?? __('server.hetzner_server'),
                            'id' => $matchedHetznerServer['id'] ?? null,
                            'status' => $matchedHetznerServer['status'] ?? null,
                        ]
                        : null;
                    $digitalOceanMatch = $matchedDigitalOceanDroplet
                        ? [
                            'name' => $matchedDigitalOceanDroplet['name'] ?? 'DigitalOcean Droplet',
                            'id' => $matchedDigitalOceanDroplet['id'] ?? null,
                            'status' => $matchedDigitalOceanDroplet['status'] ?? null,
                        ]
                        : null;
                    $vultrMatch = $matchedVultrInstance
                        ? [
                            'name' => $matchedVultrInstance['label'] ?? $matchedVultrInstance['hostname'] ?? __('server.vultr_instance'),
                            'id' => $matchedVultrInstance['id'] ?? null,
                            'status' => $matchedVultrInstance['status'] ?? null,
                        ]
                        : null;
                    $hostingerMatch = $matchedHostingerVirtualMachine
                        ? [
                            'name' => $matchedHostingerVirtualMachine['hostname'] ?? __('server.hostinger_vps'),
                            'id' => $matchedHostingerVirtualMachine['id'] ?? null,
                            'status' => $matchedHostingerVirtualMachine['state'] ?? null,
                        ]
                        : null;
                @endphp

                <form wire:submit.prevent="submit" class="application-settings-form flex flex-col gap-6">
                    {{-- Server role saves separately; keep dirty tracking on explicit-save fields. --}}
                    <x-unsaved-bar action="submit"
                        targets="name,description,ip,user,port,connectionTimeout,serverTimezone,wildcardDomain,publicIpv4,publicIpv6" />

                    <x-application.settings-section id="server-connection-section" :title="__('common.connection')"
                        :helper="__('server.configure_how_coolify_identifies_reaches_and')">
                        <x-slot:badges>
                            @if ($server->isTransferredAway())
                                <x-status-badge :label="__('server.transferred_away')" type="warning" />
                            @else
                                <x-status-badge :label="$server->isFunctional() ? __('server.ready') : __('server.validation_required')"
                                    :type="$server->isFunctional() ? 'success' : 'warning'" />
                            @endif
                        </x-slot:badges>
                        <x-slot:actions>
                            @if ($hasLinkableCloudProviders)
                                <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                                    <button type="button" class="button" @click="open = !open">
                                        <x-reicon name="plus" class="size-3.5" />
                                        {{ __('server.link_provider') }}
                                    </button>
                                    <div x-cloak x-show="open" x-transition.origin.top.right
                                        x-anchor.bottom-end.fixed.offset.4="$el.parentElement"
                                        class="fixed z-50 w-56 rounded-lg border border-neutral-200 bg-white p-1 shadow-dropdown dark:border-white/[0.1] dark:bg-raised">
                                        @if (!$server->hetzner_server_id && $availableHetznerTokens->isNotEmpty())
                                            <x-server.provider-link-modal :server="$server" provider="hetzner"
                                                providerLabel="Hetzner" tokenModel="selectedHetznerTokenId"
                                                :tokens="$availableHetznerTokens" manualModel="manualHetznerServerId"
                                                :manualLabel="__('server.server_id')" manualPlaceholder="12345678"
                                                searchByIdMethod="searchHetznerServerById"
                                                searchByIpMethod="searchHetznerServer" linkMethod="linkToHetzner"
                                                :searchError="$hetznerSearchError" :noMatch="$hetznerNoMatchFound"
                                                :matched="$hetznerMatch" />
                                        @endif
                                        @if (!$server->digitalocean_droplet_id && $availableDigitalOceanTokens->isNotEmpty())
                                            <x-server.provider-link-modal :server="$server" provider="digitalocean"
                                                providerLabel="DigitalOcean"
                                                tokenModel="selectedDigitalOceanTokenId"
                                                :tokens="$availableDigitalOceanTokens"
                                                manualModel="manualDigitalOceanDropletId"
                                                :manualLabel="__('server.droplet_id')" manualPlaceholder="12345678"
                                                searchByIdMethod="searchDigitalOceanDropletById"
                                                searchByIpMethod="searchDigitalOceanDroplet"
                                                linkMethod="linkToDigitalOcean"
                                                :searchError="$digitalOceanSearchError"
                                                :noMatch="$digitalOceanNoMatchFound" :matched="$digitalOceanMatch" />
                                        @endif
                                        @if (!$server->vultr_instance_id && $availableVultrTokens->isNotEmpty())
                                            <x-server.provider-link-modal :server="$server" provider="vultr"
                                                providerLabel="Vultr" tokenModel="selectedVultrTokenId"
                                                :tokens="$availableVultrTokens" manualModel="manualVultrInstanceId"
                                                :manualLabel="__('server.instance_id')" manualPlaceholder="6d4b…"
                                                searchByIdMethod="searchVultrInstanceById"
                                                searchByIpMethod="searchVultrInstance" linkMethod="linkToVultr"
                                                :searchError="$vultrSearchError" :noMatch="$vultrNoMatchFound"
                                                :matched="$vultrMatch" />
                                        @endif
                                        @if (!$server->hostinger_virtual_machine_id && $availableHostingerTokens->isNotEmpty())
                                            <x-server.provider-link-modal :server="$server" provider="hostinger"
                                                providerLabel="Hostinger" tokenModel="selectedHostingerTokenId"
                                                :tokens="$availableHostingerTokens"
                                                manualModel="manualHostingerVirtualMachineId"
                                                :manualLabel="__('server.virtual_machine_id')" manualPlaceholder="17923"
                                                searchByIdMethod="searchHostingerVirtualMachineById"
                                                searchByIpMethod="searchHostingerVirtualMachine"
                                                linkMethod="linkToHostinger"
                                                :searchError="$hostingerSearchError" :noMatch="$hostingerNoMatchFound"
                                                :matched="$hostingerMatch" />
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if ($server->canBeValidated())
                                <x-process-dialog closeWithX mobileFullscreen size="xl" :open="$isValidating"
                                    x-on:background-validation-finished.window="processDialogOpen = false">
                                    <x-slot:title>{{ __('server.validate_and_configure') }}</x-slot:title>
                                    <x-slot:content>
                                        <livewire:server.validate-and-install :server="$server"
                                            :ask="$server->isFunctional() && ! $isValidating" />
                                    </x-slot:content>
                                    <x-forms.button type="button" :isHighlighted="! $server->isFunctional()"
                                        @click="processDialogOpen = true" wire:click.prevent="validateServer">
                                        <x-reicon :name="$server->isFunctional() ? 'refresh' : 'alert-circle'" class="size-3.5" />
                                        {{ $server->isFunctional() ? __('server.revalidate_connection') : __('common.validate_connection') }}
                                    </x-forms.button>
                                </x-process-dialog>
                            @endif
                            @if ($server->isTransferredAway() && ! $server->isLocalhost())
                                @php
                                    $transferTarget = data_get($server->server_metadata, 'transfer.target_instance_url') ?: 'another Coolify instance';
                                    $transferredAt = data_get($server->server_metadata, 'transfer.transferred_at');
                                    $transferredAt = $transferredAt ? \Illuminate\Support\Carbon::parse($transferredAt)->toDayDateTimeString().' UTC' : 'the transfer';
                                @endphp
                                <x-modal-confirmation :title="__('server.take_back_a_transferred_server')"
                                    submitAction="enableManagement" :confirmWithPassword="false"
                                    temporaryDisableTwoStepConfirmation
                                    :step2ButtonText="__('server.i_understand_enable_management')"
                                    :confirmationText="$server->name"
                                    :confirmationLabel="__('server.enter_the_server_name_to_take')"
                                    :shortConfirmationLabel="__('common.server_name_2')"
                                    :warningMessage="__('server.changes_made_on_target_after_time', ['target' => e($transferTarget), 'time' => e($transferredAt)])"
                                    :actions="[
                                        __('server.this_instance_starts_to_run_deployments'),
                                        __('server.the_server_records_that_this_instance'),
                                        __('server.sentinel_on_the_server_is_reconfigured'),
                                        __('server.this_instance_takes_back_its_dns'),
                                    ]">
                                    <x-slot:trigger>
                                        <x-forms.button type="button" isError canGate="update" :canResource="$server">
                                            <x-reicon name="alert-triangle" class="size-3.5" />
                                            {{ __('server.enable_management') }}
                                        </x-forms.button>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            @endif
                        </x-slot:actions>

                        @if ($server->isTransferredAway())
                            <x-callout type="danger" :title="__('server.transferred_to_another_instance')" class="mb-4">
                                {!! __('server.this_server_was_transferred_to_target', [
                                    'target' => '<strong>'.e(data_get($server->server_metadata, 'transfer.target_instance_url') ?: __('server.another_coolify_instance')).'</strong>',
                                    'link' => '<a href="'.e(route('server.transfer', ['server_uuid' => $server->uuid])).'" '.wireNavigate().' class="underline">'.e(__('server.transfer_back')).'</a>',
                                ]) !!}
                            </x-callout>
                        @endif

                        <livewire:server.transfer-finish :server="$server" :key="'transfer-finish-'.$server->uuid" />

                        @if ($this->limaStartCommand)
                            <x-callout type="info" :title="__('server.start_this_lima_vm_locally')" class="mb-4">
                                <code
                                    class="mt-2 block overflow-x-auto rounded-lg bg-neutral-950 px-3 py-2 font-mono text-[11px] text-neutral-200">{{ $this->limaStartCommand }}</code>
                            </x-callout>
                        @endif

                        @if ($server->isForceDisabled() && isCloud())
                            <x-callout type="danger" :title="__('common.server_disabled')" class="mb-4">
                                {{ __('server.this_server_is_disabled_because_the') }}
                            </x-callout>
                        @endif

                        @include('livewire.server.partials.force-disabled-callout')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-forms.input canGate="update" :canResource="$server" id="name" :label="__('common.name')"
                                required :disabled="$isValidating" />
                            <x-forms.input canGate="update" :canResource="$server" id="description"
                                :label="__('common.description')" :disabled="$isValidating" />
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="password" id="ip"
                                :label="__('common.ip_address_or_domain')"
                                :helper="__('server.enter_a_hostname_or_ip_address')"
                                required :disabled="$isValidating || $server->isTransferredAway()" />
                            <x-forms.input canGate="update" :canResource="$server" id="user" :label="__('common.ssh_user')"
                                required :disabled="$isValidating || $server->isTransferredAway()" />
                            <x-forms.input canGate="update" :canResource="$server" type="number" id="port"
                                :label="__('common.ssh_port')" required :disabled="$isValidating || $server->isTransferredAway()" />
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="number"
                                id="connectionTimeout" :label="__('server.connection_timeout')"
                                :helper="__('server.seconds_to_wait_before_an_ssh')" min="1" max="300"
                                required :disabled="$isValidating" />
                            <x-forms.listbox searchable id="serverTimezone" :label="__('server.server_timezone')"
                                :helper="__('server.used_for_backups_cron_jobs_and')"
                                :searchPlaceholder="__('common.search_timezones')" :searchEmptyText="__('common.no_matching_timezone')"
                                :options="collect($this->timezones)->map(fn ($timezone) => [
                                    'value' => $timezone,
                                    'label' => $timezone,
                                ])->all()" :disabled="$isValidating" canGate="update" :canResource="$server" />
                            @if (!$isSwarmWorker && $serverRole !== 'build')
                                <x-forms.input canGate="update" :canResource="$server"
                                    placeholder="https://example.com" id="wildcardDomain" :label="__('server.wildcard_domain')"
                                    :helper="__('server.new_resources_can_receive_generated_subdomains')"
                                    :disabled="$isValidating" />
                            @endif
                        </div>

                        @if (!$server->isLocalhost() && !$isSwarmWorker && $serverRole !== 'build')
                            <div class="mt-4 grid gap-4 lg:grid-cols-3">
                                <x-forms.input canGate="update" :canResource="$server" id="publicIpv4"
                                    :label="__('server.public_ipv4')" placeholder="203.0.113.10"
                                    :helper="__('server.set_this_when_coolify_connects_to')"
                                    :disabled="$isValidating" />
                                <x-forms.input canGate="update" :canResource="$server" id="publicIpv6"
                                    :label="__('server.public_ipv6')" placeholder="2001:db8::10"
                                    :helper="__('server.set_this_when_coolify_connects_to')"
                                    :disabled="$isValidating" />
                            </div>
                        @endif

                        @if (!$server->isLocalhost())
                            <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                                <x-forms.listbox canGate="update" :canResource="$server" id="serverRole"
                                    :label="__('server.server_role')" onChange="requestServerRoleChange"
                                    :helper="__('server.builds_can_use_large_amounts_of')"
                                    :disabled="$isValidating" :options="[
                                        ['value' => 'deployment', 'label' => __('server.deployments_only'), 'description' => __('server.runs_your_resources_images_are_built')],
                                        ['value' => 'build', 'label' => 'Builds only', 'description' => 'The only role that builds images for other servers. Can also run GitHub Actions runners.'],
                                        ['value' => 'both', 'label' => 'Deployments and builds', 'description' => 'Builds and runs only the resources on this server. Not used as a build server for other servers. Can also run GitHub Actions runners.'],
                                    ]" />
                            </div>
                        @endif
                    </x-application.settings-section>

                    <x-application.settings-section id="server-overview-section" :title="__('server.server_overview')"
                        :helper="__('server.provider_state_operating_system_and_hardware')">
                        @if ($provider)
                            <x-slot:badges>
                                <x-status-badge :label="$provider . ($providerStatus ? ' · ' . ucfirst($providerStatus) : '')"
                                    :type="$providerStatusType" />
                            </x-slot:badges>
                        @endif
                        <x-slot:actions>
                            @if ($provider)
                                @if ($server->cloudProviderToken && ! $server->isTransferredAway())
                                    @if ($provider === 'Hetzner' && !$server->isFunctional() && $hetznerServerStatus === 'off')
                                        <x-forms.button type="button" wire:click.prevent="startHetznerServer" isHighlighted
                                            canGate="update" :canResource="$server">
                                            {{ __('server.power_on') }}
                                        </x-forms.button>
                                    @elseif ($provider === 'DigitalOcean' && $digitalOceanDropletStatus === 'off')
                                        <x-forms.button type="button" wire:click.prevent="startDigitalOceanDroplet"
                                            isHighlighted canGate="update" :canResource="$server">
                                            {{ __('server.power_on') }}
                                        </x-forms.button>
                                    @elseif ($provider === 'Vultr' && $vultrInstanceStatus === 'stopped')
                                        <x-forms.button type="button" wire:click.prevent="startVultrInstance" isHighlighted
                                            canGate="update" :canResource="$server">
                                            {{ __('server.power_on') }}
                                        </x-forms.button>
                                    @endif
                                @endif
                            @endif
                            <x-forms.button type="button" wire:click="refreshServerMetadata"
                                :disabled="! $server->isFunctional() && ! $canRefreshProvider"
                                :tooltip="$server->isFunctional() || $canRefreshProvider ? null : 'Validate the connection first.'">
                                <x-reicon name="refresh" class="size-3.5" />
                                {{ $server->server_metadata ? __('server.refresh_details') : __('server.fetch_server_details') }}
                            </x-forms.button>
                        </x-slot:actions>

                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-white/[0.06] dark:text-fg-dim">
                                <x-reicon name="servers" class="size-4.5" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-neutral-950 dark:text-fg">
                                    {{ $server->name }}
                                </p>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                    @if ($server->isTransferredAway())
                                        {{ __('server.this_server_was_migrated_away_from') }}
                                    @elseif ($server->isFunctional())
                                        {{ __('server.the_server_is_reachable_validated_and') }}
                                    @else
                                        {{ __('server.validate_the_ssh_connection_before_using') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($server->server_metadata)
                            @include('livewire.server.partials.server-details', ['server' => $server])
                        @endif
                    </x-application.settings-section>

                    @if ($server->validation_logs)
                        <x-application.settings-section :title="__('server.previous_validation_output')"
                            :helper="__('server.the_latest_output_produced_while_checking')">
                            <div
                                class="max-h-72 overflow-auto rounded-lg bg-neutral-950 p-4 font-mono text-xs leading-5 text-neutral-300">
                                {!! $server->validation_logs !!}
                            </div>
                        </x-application.settings-section>
                    @endif
                </form>
            @endif
        </div>
    </div>

    <x-modal-confirmation :title="__('server.use_this_server_for_deployments_and')"
        submitAction="confirmServerRoleChange" :confirmWithText="false" :confirmWithPassword="false"
        :step2ButtonText="__('server.enable_deployments_and_builds')"
        :warningMessage="__('server.builds_can_use_a_large_amount')"
        :actions="[__('server.enable_builds_on_this_deployment_server')]">
        <x-slot:trigger>
            <button id="server-role-confirmation-trigger" type="button" class="hidden" aria-hidden="true"></button>
        </x-slot:trigger>
    </x-modal-confirmation>

    @script
        <script>
            $wire.on('open-server-role-confirmation', () => {
                document.getElementById('server-role-confirmation-trigger')?.click();
            });
        </script>
    @endscript
</div>
