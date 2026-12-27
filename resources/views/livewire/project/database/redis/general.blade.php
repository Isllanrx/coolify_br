<div class="application-settings-form">
    <form wire:submit="submit" class="flex flex-col gap-6">
        <x-project-config.readonly-notice :resource="$database" />
        <x-unsaved-bar action="submit" />

        <x-application.settings-section id="database-details-section" :title="__('common.database_details')"
            :description="__('database.manage_the_identity_container_image_and_credentials_of_this_redis')">
            <x-slot:actions>
                <x-modal-input :title="__('common.resource_details')" :buttonTitle="__('common.details')">
                    <livewire:project.shared.resource-details :resource="$database" />
                </x-modal-input>
            </x-slot:actions>
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input :label="__('common.name')" id="name" canGate="update" :canResource="$database" />
                <x-forms.input :label="__('common.description')" id="description" canGate="update" :canResource="$database" />
                <div class="lg:col-span-2">
                    <x-forms.input :label="__('common.image')" id="image" required canGate="update" :canResource="$database"
                        :helper="__('database.use_a_published_redis_or_valkey')" />
                </div>
            </div>
            <x-application.settings-subsection id="credentials-section" :title="__('common.credentials')" :helper="__('database.keep_these_values_aligned_with_the_credentials_configured_inside_redis')">
                <x-callout type="warning" title="{{ $database->started_at ? __('database.keep_credentials_synchronized') : __('database.verify_the_initial_credentials') }}">
                    @if ($database->started_at)
                        {{ __('database.changing_values_here_does_not_update_redis') }}
                    @else
                        {{ __('database.these_values_can_only_be_changed') }}
                    @endif
                </x-callout>
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    @if (version_compare($redisVersion, '6.0', '>=') && $isUsernameLocked)
                        <x-forms.input :label="__('common.username')" disabled value="Locked (shown once)"
                            :helper="__('database.redis_username_is_locked_its_value')" />
                    @elseif (version_compare($redisVersion, '6.0', '>='))
                        <x-forms.input :label="__('common.username')" id="redisUsername" :required="!$database->started_at"
                            helper="{{ $database->started_at ? __('database.you_can_only_change_this_in') : __('database.shared_redis_username_values_make_this') }}"
                            :disabled="!$database->started_at && $this->isSharedVariable('REDIS_USERNAME')"
                            canGate="update" :canResource="$database" />
                    @endif
                    @if ($isPasswordHiddenForMember)
                        <x-forms.input :label="__('common.password')" disabled value="Hidden (only admins can view)" />
                    @elseif ($isPasswordLocked)
                        <x-forms.input :label="__('common.password')" disabled value="Locked (shown once)"
                            :helper="__('database.redis_password_is_locked_its_value')" />
                    @else
                        <x-forms.input :label="__('common.password')" id="redisPassword" type="password"
                            :required="!$database->started_at"
                            helper="{{ $database->started_at ? __('database.you_can_only_change_this_in') : __('database.shared_redis_password_values_make_this') }}"
                            :disabled="!$database->started_at && $this->isSharedVariable('REDIS_PASSWORD')"
                            canGate="update" :canResource="$database" />
                    @endif
                </div>
            </x-application.settings-subsection>
        </x-application.settings-section>

        <x-application.settings-section id="access-section" :title="__('common.access')"
            :description="__('database.how_applications_and_clients_connect_to')">
            <x-slot:actions>
                @if ($isPublic)
                    <x-process-dialog closeWithX size="xl">
                        <x-slot:title>{{ __('common.proxy_logs_2') }}</x-slot:title>
                        <x-slot:content>
                            <livewire:project.shared.get-logs :server="$server" :resource="$database"
                                container="{{ data_get($database, 'uuid') }}-proxy" :collapsible="false" lazy />
                        </x-slot:content>
                        <x-forms.button @click="processDialogOpen = true">{{ __('database.view_logs') }}</x-forms.button>
                    </x-process-dialog>
                @endif
            </x-slot:actions>
            <x-application.settings-subsection id="connection-section" :title="__('common.connection')" :helper="__('database.use_these_urls_to_connect_to')" first>
                <livewire:project.database.redis.status-info :database="$database" />
            </x-application.settings-subsection>
            <x-application.settings-subsection id="public-access-section" :title="__('common.public_access')" :helper="__('database.expose_this_database_through_the_managed')" class="relative">
                <x-table.loading target="instantSave" :text="__('database.updating_public_access')" />
                <div class="grid gap-4 lg:grid-cols-2">
                    <div wire:key="public-access-{{ $publicPort ?: 'unset' }}">
                        <x-forms.listbox id="isPublic" :label="__('common.access')" live onChange="instantSave"
                            :disabled="! auth()->user()->can('update', $database)" canGate="update" :canResource="$database" :options="[
                                ['value' => false, 'label' => __('database.private')],
                                ['value' => true, 'label' => blank($publicPort) ? __('database.public_through_tcp_proxy_set_public') : __('database.public_through_tcp_proxy'), 'disabled' => blank($publicPort)],
                            ]" />
                    </div>
                    <x-forms.input type="number" placeholder="6379" disabled="{{ $isPublic }}" id="publicPort"
                        :label="__('database.public_port')" canGate="update" :canResource="$database" />
                    <x-forms.input type="number" placeholder="3600" disabled="{{ $isPublic }}" id="publicPortTimeout"
                        :label="__('database.proxy_timeout')" :helper="__('database.timeout_in_seconds_the_default_is')"
                        canGate="update" :canResource="$database" />
                    <x-forms.input placeholder="3000:6379" id="portsMappings" :label="__('common.port_mappings')"
                        :helper="__('database.comma_separated_host_to_container_mappings_for_example_3000')"
                        canGate="update" :canResource="$database" />
                </div>
            </x-application.settings-subsection>
        </x-application.settings-section>

        <x-application.settings-section id="container-section" :title="__('common.container')"
            :description="__('database.docker_options_configuration_and_log_forwarding')">
            @if ($isPasswordHiddenForMember)
                <x-forms.input :label="__('common.custom_docker_options')" disabled value="Hidden (only admins can view)" />
            @else
                <x-forms.input
                    :helper="__('database.add_supported_docker_run_options_used')"
                    :placeholder="__('database.cap_add_sys_admin_device_dev')"
                    id="customDockerRunOptions" :label="__('common.custom_docker_options')" canGate="update"
                    :canResource="$database" />
            @endif
            <x-application.settings-subsection id="configuration-section" :title="__('common.configuration')" :helper="__('database.override_only_the_redis_valkey_directives')">
                @if ($isPasswordHiddenForMember)
                    <x-forms.input :label="__('database.custom_redis_valkey_configuration')" disabled value="Hidden (only admins can view)" />
                @else
                    <x-forms.textarea :placeholder="__('database.maxmemory_256mb_maxmemory_policy_allkeys_lru')"
                        :helper="__('database.coolify_automatically_applies_requirepass_using_the')"
                        :label="__('database.custom_redis_valkey_configuration')" rows="10" id="redisConf" canGate="update"
                        :canResource="$database" />
                @endif
            </x-application.settings-subsection>
            <x-application.settings-subsection id="log-delivery-section" :title="__('database.log_delivery')" :helper="__('database.forward_container_logs_to_the_drain')">
                <x-forms.listbox canGate="update" :canResource="$database" id="isLogDrainEnabled" :label="__('common.log_drain')" live onChange="instantSaveAdvanced"
                    :disabled="! auth()->user()->can('update', $database)" :options="[
                        ['value' => false, 'label' => __('database.do_not_forward_logs')],
                        ['value' => true, 'label' => __('database.forward_logs_to_the_server_drain')],
                    ]" />
            </x-application.settings-subsection>
        </x-application.settings-section>
    </form>
</div>
