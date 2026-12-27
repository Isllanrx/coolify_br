<div class="application-settings-form">
    <form wire:submit="submit" class="flex flex-col gap-6">
        <x-project-config.readonly-notice :resource="$database" />
        <x-unsaved-bar action="submit" />

        <x-application.settings-section id="database-details-section" :title="__('common.database_details')"
            :description="__('database.manage_the_identity_container_image_and_credentials_of_this_mariadb')">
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
                        :helper="__('database.use_a_published_mariadb_image_from')" />
                </div>
            </div>
            <x-application.settings-subsection id="credentials-section" :title="__('common.credentials')" :helper="__('database.keep_these_values_aligned_with_the_credentials_configured')">
                @if ($database->started_at)
                    <x-callout type="warning" :title="__('database.keep_credentials_synchronized')">
                        {{ __('database.changing_values_here_does_not_update') }}
                    </x-callout>
                @endif
                <div class="{{ $database->started_at ? 'mt-4 ' : '' }}grid gap-4 lg:grid-cols-2">
                    @if ($isPasswordHiddenForMember)
                        <x-forms.input :label="__('database.root_password')" disabled value="Hidden (only admins can view)" />
                    @else
                        <x-forms.input :label="__('database.root_password')" id="mariadbRootPassword" type="password"
                            :required="(bool) $database->started_at" canGate="update" :canResource="$database" />
                    @endif
                    <x-forms.input :label="__('database.normal_user')" id="mariadbUser" required canGate="update"
                        :canResource="$database" />
                    @if ($isPasswordHiddenForMember)
                        <x-forms.input :label="__('database.normal_user_password')" disabled value="Hidden (only admins can view)" />
                    @else
                        <x-forms.input :label="__('database.normal_user_password')" id="mariadbPassword" type="password" required
                            canGate="update" :canResource="$database" />
                    @endif
                    <x-forms.input :label="__('database.initial_database')" id="mariadbDatabase"
                        :placeholder="__('database.if_empty_it_will_match_the')"
                        :readonly="(bool) $database->started_at" canGate="update" :canResource="$database"
                        helper="{{ $database->started_at ? __('database.you_can_only_change_this_in') : null }}" />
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
                <livewire:project.database.mariadb.status-info :database="$database" />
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
                    <x-forms.input type="number" placeholder="3306" disabled="{{ $isPublic }}" id="publicPort"
                        :label="__('database.public_port')" canGate="update" :canResource="$database" />
                    <x-forms.input type="number" placeholder="3600" disabled="{{ $isPublic }}" id="publicPortTimeout"
                        :label="__('database.proxy_timeout')" :helper="__('database.timeout_in_seconds_the_default_is')"
                        canGate="update" :canResource="$database" />
                    <x-forms.input placeholder="3000:3306" id="portsMappings" :label="__('common.port_mappings')"
                        :helper="__('database.comma_separated_host_to_container_mappings_for')"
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
            <x-application.settings-subsection id="configuration-section" :title="__('common.configuration')" :helper="__('database.override_the_mariadb_configuration_used_by')">
                @if ($isPasswordHiddenForMember)
                    <x-forms.input :label="__('database.custom_mariadb_configuration')" disabled value="Hidden (only admins can view)" />
                @else
                    <x-forms.textarea :label="__('database.custom_mariadb_configuration')" rows="10" id="mariadbConf"
                        canGate="update" :canResource="$database" />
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
