<div class="application-settings-form">
    <form wire:submit="submit" class="flex flex-col gap-6">
        <x-project-config.readonly-notice :resource="$database" />
        <x-unsaved-bar action="submit" />

        @if ($anonymousDataVolume)
            <x-callout type="danger" :title="__('database.current_data_is_not_in_the')">
                <p>{!! __('database.because_of_a_bug_in_older', ['volume' => '<code>'.e($anonymousDataVolume).'</code>']) !!}</p>
                <p class="mt-2">{{ __('database.an_admin_can_click_keep_current') }}</p>
                @can('update', $database)
                    <div class="mt-3">
                        <x-modal-confirmation :title="__('database.keep_current_data_2')" :buttonTitle="__('database.keep_current_data')"
                            submitAction="keepCurrentDataVolume" :actions="[
                                __('database.use_the_unnamed_volume_volume_as', ['volume' => $anonymousDataVolume]),
                                __('database.starts_and_restarts_are_allowed_again'),
                                __('database.the_previous_data_volume_stays_on'),
                            ]" :confirmWithText="false" :confirmWithPassword="false"
                            step2ButtonText="Keep current data" />
                    </div>
                @endcan
            </x-callout>
        @endif

        <x-application.settings-section id="database-details-section" :title="__('common.database_details')"
            :description="__('database.manage_the_identity_container_image_and')">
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
                        :helper="__('database.use_a_published_clickhouse_clickhouse_server')" />
                </div>
            </div>
            <x-application.settings-subsection id="credentials-section" :title="__('common.credentials')" :helper="__('database.keep_these_values_aligned_with_the')">
                @if (!$database->started_at)
                    <x-callout type="warning" :title="__('database.verify_the_initial_credentials')">
                        {{ __('database.you_can_only_change_these_credentials') }}
                    </x-callout>
                @endif
                <div class="{{ !$database->started_at ? 'mt-4 ' : '' }}grid gap-4 lg:grid-cols-2">
                    <x-forms.input label="{{ $database->started_at ? __('database.initial_username') : __('common.username') }}"
                        id="clickhouseAdminUser" :placeholder="__('database.if_empty_clickhouse')"
                        :readonly="(bool) $database->started_at" required canGate="update" :canResource="$database" />
                    @if ($isPasswordHiddenForMember)
                        <x-forms.input :label="__('common.password')" disabled value="Hidden (only admins can view)" />
                    @else
                        <x-forms.input label="{{ $database->started_at ? __('database.initial_password') : __('common.password') }}"
                            id="clickhouseAdminPassword" type="password" required
                            :readonly="(bool) $database->started_at" canGate="update" :canResource="$database"
                            helper="{{ $database->started_at ? __('database.you_can_only_change_this_in') : null }}" />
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
                <livewire:project.database.clickhouse.status-info :database="$database" />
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
                    <x-forms.input type="number" placeholder="8123" disabled="{{ $isPublic }}" id="publicPort"
                        :label="__('database.public_port')" canGate="update" :canResource="$database" />
                    <x-forms.input type="number" placeholder="3600" disabled="{{ $isPublic }}" id="publicPortTimeout"
                        :label="__('database.proxy_timeout')" :helper="__('database.timeout_in_seconds_the_default_is')"
                        canGate="update" :canResource="$database" />
                    <x-forms.input placeholder="3000:8123" id="portsMappings" :label="__('common.port_mappings')"
                        :helper="__('database.comma_separated_host_to_container_mappings_for_example_3000_8123')"
                        canGate="update" :canResource="$database" />
                </div>
            </x-application.settings-subsection>
        </x-application.settings-section>

        <x-application.settings-section id="container-section" :title="__('common.container')"
            :description="__('database.docker_options_and_log_forwarding_for')">
            @if ($isPasswordHiddenForMember)
                <x-forms.input :label="__('common.custom_docker_options')" disabled value="Hidden (only admins can view)" />
            @else
                <x-forms.input
                    :helper="__('database.add_supported_docker_run_options_used')"
                    :placeholder="__('database.cap_add_sys_admin_device_dev')"
                    id="customDockerRunOptions" :label="__('common.custom_docker_options')" canGate="update"
                    :canResource="$database" />
            @endif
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
