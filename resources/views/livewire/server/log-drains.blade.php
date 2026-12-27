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
                        {{ __('server.only_one_log_drain_can_be') }}
                    </p>
                </x-application.settings-section>

                @php
                    $isActive = $logDrainType !== null;
                    $canUpdate = auth()->user()->can('update', $server);
                    $selectedLabel = collect($logDrainTypes)->firstWhere('value', $selectedLogDrainType)['label'] ?? '';
                @endphp
                <form wire:submit="submit" class="contents">
                    <x-unsaved-bar action="submit" />

                    <x-application.settings-section id="server-log-drain-destination-section" :title="__('common.destination')"
                        :helper="__('server.select_where_this_server_sends_container')">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <div class="w-full max-w-sm">
                                <x-forms.listbox canGate="update" :canResource="$server" id="selectedLogDrainType"
                                    :label="__('common.destination')" live :options="$logDrainTypes"
                                    :disabled="$isActive || !$canUpdate" />
                            </div>
                            @if ($canUpdate)
                                @if ($isActive)
                                    <x-forms.button type="button" wire:click="toggleLogDrain('{{ $logDrainType }}')">
                                        {{ __('server.disable_selected_label', ['selected_label' => $selectedLabel]) }}
                                    </x-forms.button>
                                @else
                                    <x-forms.button type="button" isHighlighted
                                        wire:click="toggleLogDrain('{{ $selectedLogDrainType }}')">
                                        {{ __('server.enable_selected_label', ['selected_label' => $selectedLabel]) }}
                                    </x-forms.button>
                                @endif
                            @endif
                        </div>
                    </x-application.settings-section>

                    @if ($selectedLogDrainType === 'newrelic')
                        <x-application.settings-section id="server-new-relic-drain-section" :title="__('server.new_relic')"
                            :helper="__('server.send_logs_through_the_new_relic')">
                            <div class="grid gap-4 lg:grid-cols-2">
                                <x-forms.input canGate="update" :canResource="$server" type="password"
                                    id="logDrainConfig.newrelic.license_key" :label="__('server.license_key')"
                                    :disabled="$isActive" />
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.newrelic.base_uri" :label="__('common.endpoint')"
                                    placeholder="https://log-api.eu.newrelic.com/log/v1"
                                    :helper="__('server.use_the_eu_or_us_new')"
                                    :disabled="$isActive" />
                            </div>
                        </x-application.settings-section>
                    @elseif ($selectedLogDrainType === 'axiom')
                        <x-application.settings-section id="server-axiom-drain-section" :title="__('server.axiom')"
                            :helper="__('server.send_logs_to_an_axiom_dataset')">
                            <div class="grid gap-4 lg:grid-cols-3">
                                <x-forms.input canGate="update" :canResource="$server" type="password"
                                    id="logDrainConfig.axiom.api_key" :label="__('common.api_key')"
                                    :disabled="$isActive" />
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.axiom.dataset_name" :label="__('server.dataset_name')"
                                    :disabled="$isActive" />
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.axiom.domain" :label="__('server.edge_domain')"
                                    placeholder="us-east-1.aws.edge.axiom.co"
                                    helper="Base domain of the edge deployment of your Axiom organization.<br><br>US: <code>us-east-1.aws.edge.axiom.co</code><br>EU: <code>eu-central-1.aws.edge.axiom.co</code>"
                                    :disabled="$isActive" />
                            </div>
                        </x-application.settings-section>
                    @elseif ($selectedLogDrainType === 'cloudwatch')
                        <x-application.settings-section id="server-cloudwatch-drain-section" :title="__('server.amazon_cloudwatch_logs')"
                            helper="Send container logs directly to CloudWatch Logs using the Docker awslogs logging driver.<br><br>AWS credentials are read by the Docker daemon on this server, not by Coolify. Attach an IAM instance role, or configure <code>AWS_ACCESS_KEY_ID</code> and <code>AWS_SECRET_ACCESS_KEY</code> for the Docker service or in <code>/root/.aws/credentials</code>.<br><br>The credentials need <code>logs:CreateLogStream</code> and <code>logs:PutLogEvents</code>, plus <code>logs:CreateLogGroup</code> if the log group does not exist yet.<br><br>Delivery errors do not stop containers; they appear in the Docker daemon logs (<code>journalctl -u docker</code>). Redeploy or restart resources to apply the logging driver.">
                            <div class="grid gap-4 lg:grid-cols-3">
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.cloudwatch.group" :label="__('server.log_group')" placeholder="/coolify/production"
                                    :disabled="$isActive" />
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.cloudwatch.stream_prefix" :label="__('server.log_stream_prefix')" placeholder="docker/"
                                    :helper="__('server.optional_log_streams_are_named_after')"
                                    :disabled="$isActive" />
                                <x-forms.input canGate="update" :canResource="$server"
                                    id="logDrainConfig.cloudwatch.region" :label="__('common.region')" placeholder="us-east-1"
                                    :disabled="$isActive" />
                            </div>
                        </x-application.settings-section>
                    @elseif ($selectedLogDrainType === 'custom')
                        <x-application.settings-section id="server-custom-drain-section" :title="__('server.custom_fluent_bit')"
                            :helper="__('server.provide_the_full_fluent_bit_configuration')">
                            <div class="grid gap-4 lg:grid-cols-2">
                                <x-forms.textarea canGate="update" :canResource="$server" rows="8"
                                    id="logDrainConfig.custom.config" :label="__('server.fluent_bit_configuration')"
                                    :placeholder="implode(PHP_EOL, ['[INPUT]', '    Name forward', '', '[OUTPUT]', '    Name  stdout', '    Match *'])"
                                    :disabled="$isActive" />
                                <x-forms.textarea canGate="update" :canResource="$server" rows="8"
                                    id="logDrainConfig.custom.parser_config" :label="__('server.parser_configuration')"
                                    :disabled="$isActive" />
                            </div>
                        </x-application.settings-section>
                    @endif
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
