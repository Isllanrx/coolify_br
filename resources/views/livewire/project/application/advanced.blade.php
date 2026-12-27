<div>
    @php
        $canUpdate = auth()->user()->can('update', $application);
        $labelsManagedByCoolify = $application->settings->is_container_label_readonly_enabled;
        // Use model UUIDs: Livewire update requests do not carry page route params.
        $generalRouteParameters = [
            'project_uuid' => data_get($application, 'environment.project.uuid'),
            'environment_uuid' => data_get($application, 'environment.uuid'),
            'application_uuid' => $application->uuid,
        ];
    @endphp

    <div class="flex flex-col gap-6">
        @unless ($application->is_archive_source)
        <x-application.settings-section id="advanced-build-section" :title="__('common.build_deploy')"
            :helper="__('application.how_images_are_built_how_deployments')">
            <div class="grid w-full gap-4 sm:grid-cols-2">
                <x-forms.listbox id="disableBuildCache" :label="__('application.build_cache')" onChange="instantSave"
                    :helper="__('application.disabling_the_cache_forces_a_completely')"
                    :options="[
                        ['value' => false, 'label' => __('application.use_docker_build_cache')],
                        ['value' => true, 'label' => __('application.rebuild_from_scratch_every_time')],
                    ]" :disabled="! $canUpdate" />
                <x-forms.listbox id="injectBuildArgsToDockerfile" :label="__('application.build_arguments')" onChange="instantSave"
                    :helper="__('application.when_injected_automatically_coolify_adds_arg')"
                    :options="[
                        ['value' => true, 'label' => __('application.inject_build_args_automatically')],
                        ['value' => false, 'label' => __('application.managed_manually_in_dockerfile')],
                    ]" :disabled="! $canUpdate" />
                <x-forms.listbox id="includeSourceCommitInBuild" :label="__('application.source_commit_availability')" onChange="instantSave"
                    :helper="__('application.source_commit_git_commit_hash_is')"
                    :options="[
                        ['value' => false, 'label' => __('application.runtime_only_preserves_cache')],
                        ['value' => true, 'label' => __('common.available_during_build')],
                    ]" :disabled="! $canUpdate" />
                <x-forms.listbox id="includeNetworkHostsInBuild" :label="__('application.network_hosts_during_build')" onChange="instantSave"
                    :helper="__('application.when_added_the_build_can_reach')"
                    :options="[
                        ['value' => true, 'label' => 'Add network containers as hosts'],
                        ['value' => false, 'label' => 'Do not add (preserves cache)'],
                    ]" :disabled="! $canUpdate" />
            </div>
            @if ($application->git_based())
                <x-application.settings-subsection id="advanced-deployment-section" :title="__('common.deployment')"
                    :helper="__('application.automatic_deployments_from_git_webhooks')">
                    <div class="grid w-full gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="isAutoDeployEnabled" :label="__('application.auto_deploy')" onChange="instantSave"
                            :helper="__('application.automatically_deploy_new_commits_based_on')"
                            :options="[
                                ['value' => true, 'label' => __('application.deploy_on_push_webhooks')],
                                ['value' => false, 'label' => __('application.manual_deployments_only')],
                            ]" :disabled="! $canUpdate" />
                        <x-forms.listbox id="isAutoCancelQueuedDeploymentsEnabled" :label="__('application.queued_webhook_deployments')"
                            onChange="instantSave"
                            :helper="__('application.when_a_newer_push_arrives_cancel')"
                            :options="[
                                ['value' => true, 'label' => 'Cancel when a newer push arrives'],
                                ['value' => false, 'label' => 'Deploy every push'],
                            ]" :disabled="! $canUpdate || $isAutoCancelBuildingDeploymentsEnabled" />
                        <x-forms.listbox id="isAutoCancelBuildingDeploymentsEnabled" :label="__('application.building_webhook_deployments')"
                            onChange="instantSave"
                            :helper="__('application.when_a_newer_push_arrives_also')"
                            :options="[
                                ['value' => false, 'label' => 'Let the build finish'],
                                ['value' => true, 'label' => 'Stop the build when a newer push arrives'],
                            ]" :disabled="! $canUpdate" />
                    </div>
                </x-application.settings-subsection>

                <x-application.settings-subsection id="advanced-git-section" :title="__('application.git')"
                    :helper="__('application.options_applied_while_cloning_the_repository')">
                    <div class="grid w-full gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="isGitSubmodulesEnabled" :label="__('application.submodules')" onChange="instantSave"
                            :helper="__('application.allow_git_submodules_during_the_build')"
                            :options="[
                                ['value' => true, 'label' => __('application.clone_submodules')],
                                ['value' => false, 'label' => __('application.skip_submodules')],
                            ]" :disabled="! $canUpdate" />
                        <x-forms.listbox id="isGitLfsEnabled" :label="__('application.git_lfs')" onChange="instantSave"
                            :helper="__('application.allow_git_lfs_during_the_build')"
                            :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" :disabled="! $canUpdate" />
                        <x-forms.listbox id="isGitShallowCloneEnabled" :label="__('application.clone_depth')" onChange="instantSave"
                            :helper="__('application.shallow_cloning_depth_1_speeds_up')"
                            :options="[
                                ['value' => false, 'label' => __('application.full_history')],
                                ['value' => true, 'label' => __('application.shallow_clone_latest_commit_only')],
                            ]" :disabled="! $canUpdate" />
                    </div>
                </x-application.settings-subsection>
            @endif
            @if ($application->build_pack === 'dockercompose')
                <x-application.settings-subsection id="advanced-compose-section" :title="__('application.docker_compose')"
                    :helper="__('application.advanced_behavior_for_compose_based_deployments')">
                    <div class="grid w-full gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="isRawComposeDeploymentEnabled" :label="__('application.compose_deployment')" onChange="instantSave"
                            :helper="__('application.warning_advanced_use_cases_only_in')"
                            :options="[
                                ['value' => false, 'label' => __('application.managed_by_coolify')],
                                ['value' => true, 'label' => __('application.raw_deploy_file_as_is')],
                            ]" :disabled="! $canUpdate" />
                        <x-forms.listbox id="isConnectToDockerNetworkEnabled" :label="__('common.predefined_network')" onChange="instantSave"
                            helper="By default a compose resource only gets its own internal network. Connecting to a Coolify predefined network may require different internal DNS names.<br><br>Production and its preview deployments share this network: a service name such as <b>db</b> resolves to the production container, also from a preview. Use <b>${SERVICE_NAME_DB}</b> as the hostname to reach the service of the same deployment. More info <a class='underline dark:text-white' target='_blank' href='https://coolify.io/docs/applications/deployments/preview-deployments#docker-compose-preview-names'>here</a>."
                            :options="[
                                ['value' => false, 'label' => __('common.use_the_stack_network_only')],
                                ['value' => true, 'label' => __('common.connect_to_the_predefined_coolify_network')],
                            ]" :disabled="! $canUpdate" />
                    </div>
                </x-application.settings-subsection>
            @endif
        </x-application.settings-section>
        @endunless

        <x-application.settings-section id="advanced-container-section" :title="__('common.container')"
            :helper="__('application.naming_shutdown_logs_and_gpu_access')">
            <div class="grid w-full gap-4 sm:grid-cols-2">
                <x-forms.listbox id="isConsistentContainerNameEnabled" :label="__('application.container_naming')" onChange="instantSave"
                    :helper="__('application.with_a_consistent_name_the_container', ['uuid' => $application->uuid])"
                    :options="[
                        ['value' => false, 'label' => __('application.generated_name_rolling_updates')],
                        ['value' => true, 'label' => __('application.consistent_name_no_rolling_updates')],
                    ]" :disabled="! $canUpdate" />
                @if ($isConsistentContainerNameEnabled === true)
                    <form wire:submit="saveCustomName" class="w-full">
                        <x-unsaved-bar action="saveCustomName" targets="customInternalName" />
                        <x-forms.input
                            :helper="__('application.you_can_add_a_custom_name')"
                            id="customInternalName" :label="__('application.custom_container_name')" canGate="update"
                            :canResource="$application" />
                    </form>
                @else
                    <form wire:submit="saveCustomNamePrefix" class="w-full">
                        <x-unsaved-bar action="saveCustomNamePrefix" targets="customContainerNamePrefix" />
                        <x-forms.input
                            :helper="__('application.optional_prefix_for_generated_container_names', ['uuid' => $application->uuid, 'length' => \App\Models\ApplicationSetting::MAX_CONTAINER_NAME_PREFIX_LENGTH])"
                            id="customContainerNamePrefix" :label="__('application.container_name_prefix')" :placeholder="__('application.e_g_my_api')"
                            canGate="update" :canResource="$application" />
                    </form>
                @endif
            </div>
            <x-application.settings-subsection id="advanced-operations-section" :title="__('common.operations')"
                :helper="__('application.shutdown_and_restart_behavior_for_this')">
                <div class="grid w-full gap-4 lg:grid-cols-2">
                    <x-forms.input type="number" id="stopGracePeriod" :label="__('application.stop_grace_period_seconds')"
                        placeholder="{{ DEFAULT_STOP_GRACE_PERIOD_SECONDS }}" wire:change="saveStopGracePeriod"
                        :helper="__('application.how_long_to_wait_for_graceful', ['default' => DEFAULT_STOP_GRACE_PERIOD_SECONDS, 'min' => MIN_STOP_GRACE_PERIOD_SECONDS, 'max' => MAX_STOP_GRACE_PERIOD_SECONDS])"
                        min="{{ MIN_STOP_GRACE_PERIOD_SECONDS }}" max="{{ MAX_STOP_GRACE_PERIOD_SECONDS }}"
                        canGate="update" :canResource="$application" />
                    @if ($application->build_pack !== 'dockercompose')
                        <x-forms.input type="number" min="0" max="{{ MAX_ROLLING_UPDATE_DRAIN_SECONDS }}"
                            id="rollingUpdateDrainSeconds" :label="__('application.rolling_update_drain_time_seconds')"
                            wire:change="saveRollingUpdateDrainSeconds"
                            :helper="__('application.how_long_to_wait_after_the', ['default' => DEFAULT_ROLLING_UPDATE_DRAIN_SECONDS, 'max' => MAX_ROLLING_UPDATE_DRAIN_SECONDS])"
                            canGate="update" :canResource="$application" />
                    @endif
                    <x-forms.input type="number" min="0" id="maxRestartCount" :label="__('common.max_restart_count')"
                        wire:change="saveMaxRestartCount"
                        :helper="__('application.maximum_number_of_restarts_before_coolify')"
                        canGate="update" :canResource="$application" />
                </div>
            </x-application.settings-subsection>
            <x-application.settings-subsection id="advanced-logs-section" :title="__('common.logs')"
                :helper="__('application.forward_container_logs_to_an_external')">
                <div class="grid w-full gap-4 sm:grid-cols-2">
                    <x-forms.listbox id="isLogDrainEnabled" :label="__('common.log_drain')" onChange="instantSave"
                        :helper="__('application.drain_logs_to_the_log_drain')"
                        :options="[
                            ['value' => false, 'label' => __('common.disabled')],
                            ['value' => true, 'label' => __('application.send_logs_to_the_log_drain')],
                        ]" :disabled="! $canUpdate" />
                </div>
            </x-application.settings-subsection>
            @if ($application->build_pack !== 'dockercompose')
                <x-application.settings-subsection id="advanced-gpu-section" :title="__('application.gpu')"
                    :helper="__('application.give_this_application_access_to_the')">
                    <x-slot:actions>
                        @php($canRefreshGpus = $gpuServers->contains(fn ($gpuServer) => $gpuServer->isFunctional()))
                        <x-forms.button type="button" wire:click="refreshGpus" canGate="update"
                            :canResource="$gpuServers->first()" :disabled="! $canRefreshGpus"
                            :tooltip="$canRefreshGpus ? null : __('common.validate_the_server_connection_first')">
                            <x-reicon name="refresh" class="size-3.5" />
                            {{ __('application.refresh_gpus') }}
                        </x-forms.button>
                    </x-slot:actions>
                    <x-callout type="info" :title="__('application.detected_gpus')" class="mb-5">
                        @foreach ($gpuServers as $gpuServer)
                            <div wire:key="gpu-server-{{ $gpuServer->id }}" @class(['mt-2' => ! $loop->first])>
                                <p class="font-medium text-neutral-700 dark:text-fg">
                                    <a href="{{ route('server.show', ['server_uuid' => $gpuServer->uuid]) }}"
                                        class="underline">{{ $gpuServer->name }}</a>
                                    @if (data_get($gpuServer->server_metadata, 'collected_at'))
                                        <span class="font-normal text-neutral-500 dark:text-fg-dim">{{ __('application.checked') }}
                                            {{ \Illuminate\Support\Carbon::parse(data_get($gpuServer->server_metadata, 'collected_at'))->diffForHumans() }}</span>
                                    @endif
                                </p>
                                <x-server.gpu-list :server="$gpuServer" />
                            </div>
                        @endforeach
                    </x-callout>
                    <div class="grid w-full gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="isGpuEnabled" :label="__('application.gpu_access')" onChange="instantSave"
                            :options="[
                                ['value' => false, 'label' => __('common.disabled')],
                                ['value' => true, 'label' => __('common.enabled')],
                            ]" :disabled="! $canUpdate" />
                    </div>
                    @if ($isGpuEnabled)
                        <form id="gpu-settings-form" wire:submit="submit"
                            class="mt-5 flex w-full flex-col gap-4 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                            {{-- Scope to GPU form fields; sibling instantSave listboxes share this component. --}}
                            <x-unsaved-bar action="submit"
                                targets="gpuDriver,gpuCount,gpuDeviceIds,gpuOptions" />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-forms.input :label="__('application.gpu_driver')" id="gpuDriver" canGate="update" :canResource="$application" />
                                <x-forms.input :label="__('application.gpu_count')" :placeholder="__('application.empty_means_use_all_gpus')" :helper="__('application.a_number_or_all')" id="gpuCount"
                                    canGate="update" :canResource="$application" />
                            </div>
                            <x-forms.input :label="__('application.gpu_device_ids')" placeholder="0,2"
                                :helper="__('application.comma_separated_list_of_device_ids')"
                                id="gpuDeviceIds" canGate="update" :canResource="$application" />
                            <x-forms.textarea rows="6" :label="__('application.gpu_options')" id="gpuOptions" :placeholder="__('application.key_value')"
                                :helper="__('application.driver_options_use_one_key_value')" canGate="update"
                                :canResource="$application" />
                        </form>
                    @endif
                </x-application.settings-subsection>
            @endif
        </x-application.settings-section>

        <x-application.settings-section id="advanced-proxy-section" :title="__('common.proxy')"
            :helper="__('application.how_the_proxy_serves_traffic_for')">
            @if ($labelsManagedByCoolify)
                <div class="grid w-full gap-4 sm:grid-cols-2">
                    <x-forms.listbox id="isGzipEnabled" :label="__('common.gzip_compression')" onChange="instantSave"
                        :helper="__('application.some_services_compress_data_by_default')"
                        :options="[
                            ['value' => true, 'label' => __('common.enabled')],
                            ['value' => false, 'label' => __('common.disabled')],
                        ]" :disabled="! $canUpdate" />
                    <x-forms.listbox id="isStripprefixEnabled" :label="__('common.path_prefixes')" onChange="instantSave"
                        :helper="__('application.strip_prefix_removes_prefixes_from_paths')"
                        :options="[
                            ['value' => true, 'label' => __('common.strip_prefixes')],
                            ['value' => false, 'label' => __('application.keep_paths_as_is')],
                        ]" :disabled="! $canUpdate" />
                    @if ($isTraefikProxy)
                        <x-forms.listbox id="certificateResolverMode" :label="__('common.certificate_resolver')"
                            onChange="saveCertificateResolverMode"
                            :helper="__('application.traefik_certificate_resolver_for_this_applications')"
                            :options="[
                                ['value' => 'server', 'label' => __('common.server_setting_resolver', ['resolver' => $serverCertificateResolver])],
                                ['value' => 'none', 'label' => __('common.none_use_your_own_certificates')],
                                ['value' => 'custom', 'label' => __('common.custom_resolver')],
                            ]" :disabled="! $canUpdate" />
                        @if ($certificateResolverMode === 'custom')
                            <form wire:submit="saveCertificateResolver" class="w-full">
                                <x-unsaved-bar action="saveCertificateResolver" targets="certificateResolverName" />
                                <x-forms.input id="certificateResolverName" :label="__('application.resolver_name')" placeholder="cloudflare"
                                    required
                                    :helper="__('application.name_of_a_certificate_resolver_defined')"
                                    canGate="update" :canResource="$application" />
                            </form>
                        @endif
                    @endif
                </div>
            @else
                <x-empty size="sm" :title="__('application.proxy_behavior_is_managed_through_labels')"
                    :description="__('application.container_labels_are_managed_manually_for')"
                    icon-name="globe">
                    <x-slot:contents>
                        <a class="button"
                            href="{{ route('project.application.configuration', $generalRouteParameters) }}#container-labels-section"
                            {{ wireNavigate() }}>
                            {{ __('application.go_to_container_labels') }}
                        </a>
                    </x-slot:contents>
                </x-empty>
            @endif
        </x-application.settings-section>

    </div>
</div>
