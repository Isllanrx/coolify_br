<div class="application-settings-form flex flex-col gap-6">
    <form wire:submit="submit" class="flex flex-col gap-6">
        <x-project-config.readonly-notice :resource="$database" />
        <x-unsaved-bar action="submit" />

        <x-application.settings-section id="database-details-section" :title="__('common.database_details')"
            :description="__('database.manage_the_identity_container_image_and_credentials_of_this_postgresql')">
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
                        :helper="__('database.use_a_published_postgresql_image_from')" />
                </div>
            </div>
            <x-application.settings-subsection id="credentials-section" :title="__('common.credentials')" :helper="__('database.keep_these_values_aligned_with_the_credentials_configured_inside_postgresql')">
                @if ($database->started_at)
                    <x-callout type="warning" :title="__('database.keep_credentials_synchronized')">
                        {{ __('database.changing_values_here_does_not_update_postgresql') }}
                    </x-callout>
                @endif
                <div class="{{ $database->started_at ? 'mt-4 ' : '' }}grid gap-4 lg:grid-cols-2">
                    <x-forms.input :label="__('common.username')" id="postgresUser" :placeholder="__('database.if_empty_postgres')"
                        canGate="update" :canResource="$database" />
                    @if ($isPasswordHiddenForMember)
                        <x-forms.input :label="__('common.password')" disabled value="Hidden (only admins can view)" />
                    @else
                        <x-forms.input :label="__('common.password')" id="postgresPassword" type="password" required
                            canGate="update" :canResource="$database" />
                    @endif
                    <x-forms.input :label="__('database.initial_database')" id="postgresDb"
                        :placeholder="__('database.if_empty_it_will_match_the_username')"
                        :readonly="(bool) $database->started_at" canGate="update" :canResource="$database"
                        helper="{{ $database->started_at ? __('database.you_can_only_change_this_in') : null }}" />
                </div>
            </x-application.settings-subsection>
            <x-application.settings-subsection id="initialization-section" :title="__('database.initialization')" :helper="__('database.configure_the_options_used_when_postgresql')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.input :label="__('database.initial_database_arguments')" id="postgresInitdbArgs"
                        :placeholder="__('database.leave_empty_to_use_the_image')" canGate="update" :canResource="$database"
                        :helper="__('database.used_only_on_the_first_start')" />
                    <x-forms.input :label="__('database.host_authentication_method')" id="postgresHostAuthMethod"
                        :placeholder="__('database.leave_empty_to_use_the_image')" canGate="update" :canResource="$database"
                        :helper="__('database.used_only_on_the_first_start')" />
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
                <livewire:project.database.postgresql.status-info :database="$database" />
            </x-application.settings-subsection>
            <x-application.settings-subsection id="public-access-section" :title="__('common.public_access')" :helper="__('database.expose_this_database_through_the_managed')" class="relative">
                <x-table.loading target="instantSave" :text="__('database.updating_public_access')" />
                <div class="grid gap-4 lg:grid-cols-2">
                    <div wire:key="public-access-{{ $publicPort ?: 'unset' }}">
                        <x-forms.listbox id="isPublic" :label="__('common.access')" live onChange="instantSave" :onChangeArgs="[]"
                            :disabled="! auth()->user()->can('update', $database)" canGate="update" :canResource="$database" :options="[
                                ['value' => false, 'label' => __('database.private')],
                                ['value' => true, 'label' => blank($publicPort) ? __('database.public_through_tcp_proxy_set_public') : __('database.public_through_tcp_proxy'), 'disabled' => blank($publicPort)],
                            ]" />
                    </div>
                    <x-forms.input type="number" placeholder="5432" disabled="{{ $isPublic }}" id="publicPort"
                        :label="__('database.public_port')" canGate="update" :canResource="$database" />
                    <x-forms.input type="number" placeholder="3600" disabled="{{ $isPublic }}" id="publicPortTimeout"
                        :label="__('database.proxy_timeout')" :helper="__('database.timeout_in_seconds_the_default_is')"
                        canGate="update" :canResource="$database" />
                    <x-forms.input placeholder="3000:5432" id="portsMappings" :label="__('common.port_mappings')"
                        :helper="__('database.comma_separated_host_to_container_mappings_for_example')"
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
            <x-application.settings-subsection id="configuration-section" :title="__('common.configuration')" :helper="__('database.override_the_postgresql_configuration_used_by')">
                @if ($isPasswordHiddenForMember)
                    <x-forms.input :label="__('database.custom_postgresql_configuration')" disabled value="Hidden (only admins can view)" />
                @else
                    <x-forms.textarea :label="__('database.custom_postgresql_configuration')" rows="10" id="postgresConf"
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

    <x-application.settings-section id="initialization-scripts-section" :title="__('common.initialization_scripts')"
        :description="__('database.run_sql_files_in_order_when')" flush>
        <x-slot:actions>
            @can('update', $database)
                <x-modal-input :buttonTitle="__('common.add')" :title="__('database.new_initialization_script')">
                    <form class="flex w-full flex-col gap-4" wire:submit="save_new_init_script">
                        <x-forms.input placeholder="create_test_db.sql" id="new_filename" :label="__('common.filename')" required />
                        <x-forms.textarea rows="16" :placeholder="__('database.create_database_test')" id="new_content"
                            :label="__('common.content')" required />
                        <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                            <x-forms.button type="submit">{{ __('database.add_script') }}</x-forms.button>
                        </div>
                    </form>
                </x-modal-input>
            @endcan
        </x-slot:actions>
        <div class="divide-y divide-neutral-200 dark:divide-border-subtle">
            @if ($isPasswordHiddenForMember)
                <x-empty :title="__('common.hidden_only_admins_can_view')"
                    :description="__('database.initialization_scripts_can_contain_credentials')" />
            @else
                @forelse($initScripts ?? [] as $script)
                    <livewire:project.database.init-script :database="$database" :script="$script"
                        :wire:key="'init-script-'.md5($script['filename'])" />
                @empty
                    <x-empty :title="__('database.no_initialization_scripts')"
                        :description="__('database.add_a_sql_file_to_run')" />
                @endforelse
            @endif
        </div>
    </x-application.settings-section>
</div>
