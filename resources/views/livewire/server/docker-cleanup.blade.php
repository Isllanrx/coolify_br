<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.docker_cleanup') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="docker-cleanup" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            <form wire:submit="submit" class="contents">
                {{-- Scope to cron/threshold fields; listboxes use instantSave and would flash the bar. --}}
                <x-unsaved-bar action="submit"
                    targets="dockerCleanupFrequency,dockerCleanupThreshold" />

                <x-application.settings-section id="docker-cleanup-overview-section" :title="__('server.docker_cleanup_2')"
                    :helper="__('server.remove_unused_docker_data_and_keep')">
                    <x-slot:actions>
                        @can('update', $server)
                            <x-modal-confirmation :title="__('server.confirm_docker_cleanup')"
                                :buttonTitle="__('server.run_cleanup')" isHighlightedButton submitAction="manualCleanup"
                                :actions="[
                                    __('server.deletes_stopped_containers_managed_by_coolify'),
                                    __('server.deletes_unused_images_and_clears_the'),
                                    __('server.removes_old_coolify_helper_images'),
                                    __('server.may_delete_unused_volumes_or_networks'),
                                ]" :confirmWithText="false" :confirmWithPassword="false"
                                :step2ButtonText="__('server.run_docker_cleanup')" />
                        @endcan
                    </x-slot:actions>

                    @if (!isCloud() && $this->isCleanupStale)
                        <x-callout type="warning" :title="__('server.docker_cleanup_may_be_stalled')">
                            {{ __('server.the_last_cleanup_ran') }} {{ $this->lastExecutionTime ?? 'at an unknown time' }}.
                            @if (!$this->isSchedulerHealthy)
                                {{ __('server.the_scheduled_job_manager_also_appears') }}
                            @endif
                            {!! __('server.run_command_on_the_coolify_instance', ['command' => '<code class="rounded bg-black/10 px-1 dark:bg-white/10">php artisan cleanup:redis --clear-locks</code>']) !!}
                        </x-callout>
                    @else
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                                <x-reicon name="storages" class="size-4" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-neutral-950 dark:text-fg">{{ __('server.scheduled_maintenance') }}</p>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                    {{ __('server.cleanup_runs_automatically_using_the_schedule') }}
                                </p>
                            </div>
                        </div>
                    @endif
                    <x-application.settings-subsection id="docker-cleanup-configuration-section"
                        :title="__('common.schedule')"
                        :helper="__('server.choose_when_cleanup_runs_and_whether')">
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input canGate="update" :canResource="$server" placeholder="0 0 * * *"
                                id="dockerCleanupFrequency" :label="__('server.cleanup_frequency')" required
                                :helper="__('server.cron_expression_or_preset_such_as_hourly')" />
                            <x-forms.listbox id="forceDockerCleanup" :label="__('server.cleanup_trigger')"
                                :helper="__('server.forced_cleanup_runs_on_every_schedule')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('server.only_above_disk_threshold')],
                                    ['value' => true, 'label' => __('server.run_on_every_schedule')],
                                ]" />
                            @if (!$forceDockerCleanup)
                                <x-forms.input canGate="update" :canResource="$server" id="dockerCleanupThreshold"
                                    type="number" min="1" max="99" :label="__('server.disk_threshold')" required
                                    :helper="__('server.run_cleanup_after_disk_usage_exceeds')" />
                            @endif
                        </div>
                    </x-application.settings-subsection>
                    <x-application.settings-subsection id="docker-cleanup-advanced-section" :title="__('server.advanced_cleanup')"
                        :helper="__('server.control_destructive_cleanup_behavior_and_application')">
                        <x-callout type="warning" :title="__('server.these_options_can_remove_recoverable_data')">
                            {{ __('server.unused_volumes_may_contain_data_from') }}
                        </x-callout>

                        <div class="mt-4 grid gap-4 lg:grid-cols-3">
                            <x-forms.listbox id="deleteUnusedVolumes" :label="__('server.unused_volumes')"
                                :helper="__('server.permanently_remove_volumes_not_attached_to')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('server.keep_unused_volumes')],
                                    ['value' => true, 'label' => __('server.delete_unused_volumes')],
                                ]" />
                            <x-forms.listbox id="deleteUnusedNetworks" :label="__('server.unused_networks')"
                                :helper="__('server.remove_docker_networks_not_attached_to')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('server.keep_unused_networks')],
                                    ['value' => true, 'label' => __('server.delete_unused_networks')],
                                ]" />
                            <x-forms.listbox id="disableApplicationImageRetention" :label="__('server.application_images')"
                                :helper="__('server.choose_keep_retained_images_to_follow')"
                                onChange="instantSave" :options="[
                                    ['value' => false, 'label' => __('server.keep_retained_images')],
                                    ['value' => true, 'label' => __('server.delete_all_old_images')],
                                ]" />
                        </div>
                    </x-application.settings-subsection>
                </x-application.settings-section>

            </form>

            <x-application.settings-section id="docker-cleanup-executions-section" :title="__('common.recent_executions')"
                :helper="__('server.review_cleanup_status_duration_and_command')" flush>
                <livewire:server.docker-cleanup-executions :server="$server" />
            </x-application.settings-section>
        </div>
    </div>
</div>
