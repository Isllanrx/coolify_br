<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('common.advanced') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="advanced" />

        <form wire:submit="submit" class="application-settings-form flex w-full flex-col gap-6">
            <x-unsaved-bar action="submit" />

            <x-application.settings-section id="server-disk-usage-section" :title="__('common.disk_usage')"
                :helper="__('server.control_when_coolify_checks_this_server')">
                <div class="grid gap-4 lg:grid-cols-3">
                    <x-forms.input canGate="update" :canResource="$server" placeholder="0 23 * * *"
                        id="serverDiskUsageCheckFrequency" :label="__('common.check_frequency')" required
                        :helper="__('server.cron_expression_or_preset_such_as_hourly')" />
                    <x-forms.input canGate="update" :canResource="$server"
                        id="serverDiskUsageNotificationThreshold" type="number" min="1" max="99"
                        :label="__('server.notification_threshold')" required
                        :helper="__('server.notify_the_team_when_root_filesystem')" />
                    <x-forms.input canGate="update" :canResource="$server"
                        id="serverDiskUsageNotificationIntervalHours" type="number" min="1" max="720"
                        :label="__('server.notification_interval_hours')" required
                        :helper="__('server.minimum_time_between_high_disk_usage')" />
                </div>
            </x-application.settings-section>

            <x-application.settings-section id="server-backups-section" :title="__('common.backups')"
                :helper="__('server.limit_how_much_cpu_volume_backup')">
                <x-forms.listbox canGate="update" :canResource="$server" id="backupCompressionCpuPercentage"
                    :label="__('server.backup_compression_cpu')" onChange="instantSave"
                    :helper="__('server.sets_how_many_cpu_threads_can')" :options="[
                        ['value' => 25, 'label' => __('server.low_25')],
                        ['value' => 50, 'label' => __('server.balanced_50')],
                        ['value' => 75, 'label' => __('server.high_75')],
                        ['value' => 100, 'label' => __('server.maximum_100')],
                    ]" />
            </x-application.settings-section>

            <x-application.settings-section id="server-builds-section" :title="__('server.builds')"
                :helper="__('server.set_deployment_concurrency_execution_timeouts_and')">
                <div class="grid gap-4 lg:grid-cols-3">
                    <x-forms.input canGate="update" :canResource="$server" id="concurrentBuilds"
                        type="number" min="1" :label="__('server.concurrent_builds')" required
                        :helper="__('server.maximum_deployments_that_can_build_at')" />
                    <x-forms.input canGate="update" :canResource="$server" id="dynamicTimeout"
                        type="number" min="1" :label="__('server.deployment_timeout')" required
                        :helper="__('server.maximum_deployment_duration_in_seconds')" />
                    <x-forms.input canGate="update" :canResource="$server" id="deploymentQueueLimit"
                        type="number" min="1" :label="__('server.queue_limit')" required
                        :helper="__('server.maximum_queued_deployments_before_new_requests')" />
                </div>
            </x-application.settings-section>
        </form>
    </div>
</div>
