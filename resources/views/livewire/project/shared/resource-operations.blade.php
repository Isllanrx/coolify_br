<div x-on:migrate-resource-confirmed.window="$wire.migrateTo(selectedMigrateDestination)"
    x-on:clone-resource-confirmed.window="$wire.cloneTo(selectedCloneDestination, selectedCloneEnvironment)" x-data="{
    selectedCloneServer: null,
    selectedCloneDestination: null,
    selectedCloneProject: null,
    selectedCloneEnvironment: null,
    selectedMigrateServer: null,
    selectedMigrateDestination: null,
    selectedMoveProject: null,
    selectedMoveEnvironment: null,
    currentProjectId: {{ $resource->environment->project->id }},
    currentEnvironmentId: {{ $resource->environment->id }},
    currentServerId: @js($resource->destination->server->id),
    currentDestinationUuid: @js($resource->destination->uuid),
    servers: @js(
        $servers->map(
            fn ($server) => [
                'id' => $server->id,
                'name' => $server->name,
                'ip' => $server->ip,
                'is_functional' => $server->isFunctional(),
                'destinations' => $server->destinations()->map(
                    fn ($destination) => [
                        'id' => $destination->id,
                        'uuid' => $destination->uuid,
                        'name' => $destination->name,
                        'server_id' => $server->id,
                    ],
                ),
            ],
        )->values(),
    ),
    projects: @js(
        $projects->map(
            fn ($project) => [
                'id' => $project->id,
                'name' => $project->name,
                'environments' => $project->environments->map(
                    fn ($environment) => [
                        'id' => $environment->id,
                        'name' => $environment->name,
                        'project_id' => $project->id,
                    ],
                )->values(),
            ],
        )->values(),
    ),
    get availableDestinations() {
        if (this.selectedCloneServer === null || this.selectedCloneServer === '') return [];
        const server = this.servers.find(server => server.id == this.selectedCloneServer);
        return server ? server.destinations : [];
    },
    get availableMigrateDestinations() {
        if (this.selectedMigrateServer === null || this.selectedMigrateServer === '') return [];
        const server = this.servers.find(server => server.id == this.selectedMigrateServer);
        if (!server) return [];
        return server.destinations.filter(destination => destination.uuid !== this.currentDestinationUuid);
    },
    get isCrossServerMigration() {
        return this.selectedMigrateServer && this.selectedMigrateServer != this.currentServerId;
    },
    get availableCloneEnvironments() {
        if (this.selectedCloneProject === null || this.selectedCloneProject === '') return [];
        const project = this.projects.find(project => project.id == this.selectedCloneProject);
        return project ? project.environments : [];
    },
    get availableEnvironments() {
        if (!this.selectedMoveProject) return [];
        const project = this.projects.find(project => project.id == this.selectedMoveProject);
        if (!project) return [];
        return project.environments.filter(environment => {
            if (project.id == this.currentProjectId) {
                return environment.id != this.currentEnvironmentId;
            }
            return true;
        });
    },
    get isCurrentProjectSelected() {
        return this.selectedMoveProject == this.currentProjectId;
    },
    get cloneServerOptions() {
        return [
            ...this.servers.map(server => ({
                value: server.id,
                label: `${server.name} (${server.ip})${server.id == this.currentServerId ? ' (current)' : ''}`,
            })),
            ...@js(
                $buildServers->map(
                    fn ($server) => [
                        'value' => "build-{$server->id}",
                        'label' => "{$server->name} (build server)",
                        'disabled' => true,
                    ],
                )->values(),
            ),
        ];
    },
    get cloneDestinationOptions() {
        return this.availableDestinations.map(destination => ({
            value: destination.uuid,
            label: destination.name + (destination.uuid == this.currentDestinationUuid ? ' (current)' : ''),
        }));
    },
    get migrateServerOptions() {
        return this.servers
            .filter(server => server.is_functional && server.id != this.currentServerId)
            .map(server => ({
                value: server.id,
                label: `${server.name} (${server.ip})`,
            }));
    },
    get migrateDestinationOptions() {
        return this.availableMigrateDestinations.map(destination => ({
            value: destination.uuid,
            label: destination.name,
        }));
    },
    get cloneProjectOptions() {
        return this.projects.map(project => ({
            value: project.id,
            label: project.name + (project.id == this.currentProjectId ? ' (current)' : ''),
        }));
    },
    get cloneEnvironmentOptions() {
        return this.availableCloneEnvironments.map(environment => ({
            value: environment.id,
            label: environment.name + (environment.id == this.currentEnvironmentId ? ' (current)' : ''),
        }));
    },
    get moveProjectOptions() {
        return this.projects.map(project => ({
            value: project.id,
            label: project.name + (project.id == this.currentProjectId ? ' (current)' : ''),
        }));
    },
    get moveEnvironmentOptions() {
        return this.availableEnvironments.map(environment => ({
            value: environment.id,
            label: environment.name,
        }));
    }
}" x-init="
    selectedCloneServer = currentServerId;
    selectedCloneDestination = currentDestinationUuid;
    selectedCloneProject = currentProjectId;
    selectedCloneEnvironment = currentEnvironmentId;
    selectedMigrateServer = null;
    selectedMigrateDestination = null;
    $watch('selectedCloneServer', () => selectedCloneDestination = null);
    $watch('selectedCloneProject', () => selectedCloneEnvironment = null);
    $watch('selectedMigrateServer', () => selectedMigrateDestination = null);
    $watch('selectedMoveProject', () => selectedMoveEnvironment = null);
" class="flex flex-col gap-6">
    @can('update', $resource)
        <x-application.settings-section id="clone-resource-section" :title="__('common.clone_resource')"
            :helper="__('project.create_a_copy_of_this_resource')">
            <x-callout type="info" :title="__('project.what_is_copied')">
                {{ __('project.cloning_copies_settings_environment_variables_and') }}
            </x-callout>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <x-forms.listbox id="clone-resource-server" :label="__('common.server')" :wire="false"
                    x-model="selectedCloneServer" x-effect="options = cloneServerOptions"
                    :placeholder="__('project.choose_a_server')" />

                <x-forms.listbox id="clone-resource-destination" :label="__('project.network_destination')" :wire="false"
                    x-model="selectedCloneDestination" x-effect="options = cloneDestinationOptions"
                    x-bind:disabled="selectedCloneServer === null || selectedCloneServer === ''"
                    :placeholder="__('project.choose_a_destination')"
                    :emptyText="__('project.no_network_destinations_are_available_on')" />

                <x-forms.listbox id="clone-resource-project" :label="__('common.project')" :wire="false"
                    x-model="selectedCloneProject" x-effect="options = cloneProjectOptions"
                    :placeholder="__('project.choose_a_project')" />

                <x-forms.listbox id="clone-resource-environment" :label="__('common.environment')" :wire="false"
                    x-model="selectedCloneEnvironment" x-effect="options = cloneEnvironmentOptions"
                    x-bind:disabled="!selectedCloneProject || availableCloneEnvironments.length === 0"
                    :placeholder="__('project.choose_an_environment')" />
            </div>

            <div class="mt-4 flex">
                <x-forms.checkbox id="cloneVolumeData" live :label="__('project.clone_volume_data')"
                    :helper="__('project.copies_the_data_of_the_persistent')" />
            </div>

            <div
                class="mt-4 flex flex-col gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.07]">
                @if ($cloneVolumeData)
                    <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                        {{ __('project.a_running_resource_is_stopped_while') }}
                    </p>
                    <x-modal-confirmation :title="__('project.clone_this_resource_with_its_volume')" submitAction="clone-resource-confirmed"
                        dispatchAction :confirmWithText="false" :confirmWithPassword="false"
                        :step2ButtonText="__('common.clone_resource')"
                        :warningMessage="__('project.a_running_resource_is_unavailable_while')"
                        :actions="[
                            __('project.if_the_resource_is_running_it'),
                            __('project.the_resource_is_started_again_after'),
                        ]">
                        <x-slot:trigger>
                            <x-forms.button x-bind:disabled="!selectedCloneDestination || !selectedCloneEnvironment">
                                {{ __('common.clone_resource') }}
                            </x-forms.button>
                        </x-slot:trigger>
                    </x-modal-confirmation>
                @else
                    <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                        {{ __('project.the_running_resource_will_not_be') }}
                    </p>
                    <x-forms.button wire:key="clone-resource-without-volume-data"
                        x-bind:disabled="!selectedCloneDestination || !selectedCloneEnvironment"
                        @click="$wire.cloneTo(selectedCloneDestination, selectedCloneEnvironment)">
                        {{ __('common.clone_resource') }}
                    </x-forms.button>
                @endif
            </div>
        </x-application.settings-section>

        @if (isDev())
            <x-application.settings-section id="migrate-destination-section" :title="__('project.migrate_to_another_server')"
                :helper="__('project.move_this_resource_to_a_different')">
                <x-slot:actions>
                    <x-status-badge status="Dev" type="warning" />
                </x-slot:actions>
                <x-callout type="warning" :title="__('project.downtime')">
                    {{ __('project.migration_stops_the_resource_on_the') }}
                </x-callout>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <x-forms.listbox id="migrate-resource-server" :label="__('project.target_server')" :wire="false"
                        x-model="selectedMigrateServer" x-effect="options = migrateServerOptions"
                        :placeholder="__('project.choose_a_server')"
                        :emptyText="__('project.no_other_validated_and_reachable_servers')" />

                    <x-forms.listbox id="migrate-resource-destination" :label="__('project.network_destination')" :wire="false"
                        x-model="selectedMigrateDestination" x-effect="options = migrateDestinationOptions"
                        x-bind:disabled="selectedMigrateServer === null || selectedMigrateServer === ''"
                        :placeholder="__('project.choose_a_destination')"
                        :emptyText="__('project.no_network_destinations_are_available_on')" />
                </div>

                <div x-show="selectedMigrateDestination" x-cloak class="mt-4 flex">
                    <x-forms.checkbox id="migrateVolumeData" live :label="__('project.migrate_persistent_volume_data')"
                        :helper="__('project.named_docker_volumes_and_bind_mount')" />
                </div>

                <div x-show="selectedMigrateDestination" x-cloak
                    class="mt-4 flex flex-col gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.07]">
                    <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                        {{ __('project.the_resource_keeps_the_same_uuid') }}
                    </p>
                    <x-modal-confirmation :title="__('project.migrate_this_resource')" submitAction="migrate-resource-confirmed"
                        dispatchAction :confirmWithText="false" :confirmWithPassword="false"
                        step2ButtonText="Migrate resource"
                        :actions="[
                            __('project.the_resource_will_be_stopped_on'),
                            __('project.redeploy_the_resource_after_the_migration'),
                        ]">
                        <x-slot:trigger>
                            <x-forms.button>{{ __('project.migrate_resource') }}</x-forms.button>
                        </x-slot:trigger>
                    </x-modal-confirmation>
                </div>
            </x-application.settings-section>
        @endif

        <x-application.settings-section id="move-resource-section" :title="__('common.move_resource')"
            :helper="__('project.transfer_this_resource_to_another_project')">
            @if ($projects->count() > 0)
                <div class="grid gap-4 md:grid-cols-2">
                    <x-forms.listbox id="move-resource-project" :label="__('common.project')" :wire="false"
                        x-model="selectedMoveProject" x-effect="options = moveProjectOptions"
                        :placeholder="__('project.choose_a_project')" />

                    <x-forms.listbox id="move-resource-environment" :label="__('common.environment')"
                        :helper="__('project.the_current_environment_is_excluded')" :wire="false"
                        x-model="selectedMoveEnvironment" x-effect="options = moveEnvironmentOptions"
                        x-bind:disabled="!selectedMoveProject || availableEnvironments.length === 0"
                        :placeholder="__('project.choose_an_environment')" />
                </div>

                <div x-show="selectedMoveEnvironment" x-cloak
                    class="mt-4 flex flex-col gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.07]">
                    <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                        {{ __('project.all_configuration_will_move_with_the') }}
                    </p>
                    <x-forms.button @click="$wire.moveTo(selectedMoveEnvironment)">
                        {{ __('common.move_resource') }}
                    </x-forms.button>
                </div>
            @else
                <x-empty size="sm" :title="__('project.no_destination_environments')"
                    :description="__('project.create_another_project_or_environment_before')"
                    icon-name="projects" />
            @endif
        </x-application.settings-section>
    @endcan

    @if ($isTeamAdmin)
        <x-application.settings-section id="export-resource-section" :title="__('project.export_as_coolify_json')"
            :helper="__('project.download_the_current_settings_of_this')">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                    {{ __('project.the_file_holds_only_this_resource') }}
                </p>
                <x-forms.button wire:click="downloadExport" :title="__('project.download_coolify_json_with_the_current')">
                    <x-reicon name="download" class="size-3.5" />
                    {{ __('common.export') }}
                </x-forms.button>
            </div>
        </x-application.settings-section>
    @endif

    @cannot('update', $resource)
        <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
            {{ __('project.you_do_not_have_permission_to') }}
        </x-callout>
    @endcannot
</div>
