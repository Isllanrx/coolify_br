<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.log_drains') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="log-drains" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            @if ($server->isFunctional())
                <x-application.settings-section id="server-log-drains-overview-section" :title="__('server.log_drains_2')"
                    :helper="__('server.forward_container_logs_from_this_server_to')">
                    <x-slot:actions>
                        <x-status-badge :status="$server->isLogDrainEnabled() ? __('common.active') : __('common.not_configured')"
                            :type="$server->isLogDrainEnabled() ? 'success' : 'neutral'" />
                    </x-slot:actions>
                    <p class="text-sm leading-6 text-neutral-600 dark:text-fg-dim">
                        {{ __('server.only_one_log_drain_can_be_active') }}
                    </p>
                </x-application.settings-section>

                <form wire:submit="submit" class="contents">
                    <x-unsaved-bar action="submit" />

                    <x-application.settings-section id="server-new-relic-drain-section" :title="__('server.new_relic')"
                        :helper="__('server.send_logs_through_the_new_relic')">
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.listbox canGate="update" :canResource="$server" id="isLogDrainNewRelicEnabled" :label="__('common.status')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('common.disabled')],
                                    ['value' => true, 'label' => __('common.enabled')],
                                ]"
                                :disabled="$isLogDrainAxiomEnabled || $isLogDrainCustomEnabled || $isLogDrainCloudwatchEnabled || !auth()->user()->can('update', $server)" />
                            <x-forms.input canGate="update" :canResource="$server" type="password" :required="$isLogDrainNewRelicEnabled"
                                id="logDrainNewRelicLicenseKey" :label="__('server.license_key')"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.input canGate="update" :canResource="$server" :required="$isLogDrainNewRelicEnabled"
                                id="logDrainNewRelicBaseUri" :label="__('common.endpoint')"
                                placeholder="https://log-api.eu.newrelic.com/log/v1"
                                :helper="__('server.use_the_eu_or_us_new')"
                                :disabled="$server->isLogDrainEnabled()" />
                        </div>
                    </x-application.settings-section>
                    <x-application.settings-section id="server-axiom-drain-section" :title="__('server.axiom')"
                        :helper="__('server.send_logs_to_an_axiom_dataset')">
                        <div class="mb-4 max-w-sm">
                            <x-forms.listbox canGate="update" :canResource="$server" id="isLogDrainAxiomEnabled" :label="__('common.status')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('common.disabled')],
                                    ['value' => true, 'label' => __('common.enabled')],
                                ]"
                                :disabled="$isLogDrainNewRelicEnabled || $isLogDrainCustomEnabled || $isLogDrainCloudwatchEnabled || !auth()->user()->can('update', $server)" />
                        </div>
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" type="password" :required="$isLogDrainAxiomEnabled"
                                id="logDrainAxiomApiKey" :label="__('common.api_key')"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.input canGate="update" :canResource="$server" :required="$isLogDrainAxiomEnabled"
                                id="logDrainAxiomDatasetName" :label="__('server.dataset_name')"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.input canGate="update" :canResource="$server" :required="$isLogDrainAxiomEnabled"
                                id="logDrainAxiomDomain" :label="__('server.edge_domain')"
                                placeholder="us-east-1.aws.edge.axiom.co"
                                :helper="__('server.base_domain_of_the_edge_deployment')"
                                :disabled="$server->isLogDrainEnabled()" />
                        </div>
                    </x-application.settings-section>
                    <x-application.settings-section id="server-cloudwatch-drain-section" :title="__('server.amazon_cloudwatch_logs')"
                        :helper="__('server.send_container_logs_directly_to_cloudwatch')">
                        <div class="mb-4 max-w-sm">
                            <x-forms.listbox canGate="update" :canResource="$server" id="isLogDrainCloudwatchEnabled" :label="__('common.status')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('common.disabled')],
                                    ['value' => true, 'label' => __('common.enabled')],
                                ]"
                                :disabled="$isLogDrainNewRelicEnabled || $isLogDrainAxiomEnabled || $isLogDrainCustomEnabled || !auth()->user()->can('update', $server)" />
                        </div>
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" :required="$isLogDrainCloudwatchEnabled"
                                id="logDrainCloudwatchGroup" :label="__('server.log_group')" placeholder="/coolify/production"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.input canGate="update" :canResource="$server"
                                id="logDrainCloudwatchStreamPrefix" :label="__('server.log_stream_prefix')" placeholder="docker/"
                                :helper="__('server.optional_log_streams_are_named_after')"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.input canGate="update" :canResource="$server" :required="$isLogDrainCloudwatchEnabled"
                                id="logDrainCloudwatchRegion" :label="__('common.region')" placeholder="us-east-1"
                                :disabled="$server->isLogDrainEnabled()" />
                        </div>
                    </x-application.settings-section>
                    <x-application.settings-section id="server-custom-drain-section" :title="__('server.custom_fluent_bit')"
                        :helper="__('server.provide_the_full_fluent_bit_configuration')">
                        <div class="mb-4 max-w-sm">
                            <x-forms.listbox canGate="update" :canResource="$server" id="isLogDrainCustomEnabled" :label="__('common.status')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('common.disabled')],
                                    ['value' => true, 'label' => __('common.enabled')],
                                ]"
                                :disabled="$isLogDrainNewRelicEnabled || $isLogDrainAxiomEnabled || $isLogDrainCloudwatchEnabled || !auth()->user()->can('update', $server)" />
                        </div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <x-forms.textarea canGate="update" :canResource="$server" rows="8" :required="$isLogDrainCustomEnabled"
                                id="logDrainCustomConfig" :label="__('server.fluent_bit_configuration')"
                                :placeholder="implode(PHP_EOL, ['[INPUT]', '    Name forward', '', '[OUTPUT]', '    Name  stdout', '    Match *'])"
                                :disabled="$server->isLogDrainEnabled()" />
                            <x-forms.textarea canGate="update" :canResource="$server" rows="8"
                                id="logDrainCustomConfigParser" :label="__('server.parser_configuration')"
                                :disabled="$server->isLogDrainEnabled()" />
                        </div>
                    </x-application.settings-section>
                </form>
            @else
                <x-application.settings-section :title="__('server.log_drains_2')"
                    :helper="__('server.forward_container_logs_from_this_server')">
                    <x-empty size="sm" :title="__('server.server_validation_required')"
                        :description="__('server.validate_this_server_before_configuring_log')"
                        icon-name="notifications" />
                </x-application.settings-section>
            @endif
        </div>
    </div>
</div>
