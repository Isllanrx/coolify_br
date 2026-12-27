<div class="application-settings-form">
    <form wire:submit="submit" class="flex flex-col gap-6">
        <x-project-config.readonly-notice :resource="$database" />
        <x-unsaved-bar action="submit" />

        <x-application.settings-section id="database-details-section" :title="__('common.database_details')"
            :description="__('database.manage_the_identity_container_image_and_database')">
            <x-slot:actions>
                <x-experimental-badge />
                <x-modal-input :title="__('common.resource_details')" :buttonTitle="__('common.details')">
                    <livewire:project.shared.resource-details :resource="$database" />
                </x-modal-input>
            </x-slot:actions>
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input :label="__('common.name')" id="name" canGate="update" :canResource="$database" />
                <x-forms.input :label="__('common.description')" id="description" canGate="update" :canResource="$database" />
                <div class="lg:col-span-2">
                    <x-forms.input :label="__('common.image')" id="image" required canGate="update" :canResource="$database"
                        :helper="__('database.use_a_published_peakimages_sqlite_image')" />
                </div>
            </div>
            <x-application.settings-subsection id="database-files-section" :title="__('database.database_files')" :helper="__('database.applications_use_these_databases_by_mounting')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.input :label="__('database.file_names')" id="sqliteDatabases" placeholder="database.sqlite" required
                        canGate="update" :canResource="$database"
                        :helper="__('database.comma_separated_file_names_missing_files')" />
                </div>
            </x-application.settings-subsection>
        </x-application.settings-section>

        <livewire:project.database.sqlite.connect-application :database="$database" />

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
