<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('common.swarm') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="swarm" />

        <div class="application-settings-form w-full">
            <x-application.settings-section id="server-swarm-section" :title="__('common.docker_swarm')"
                :helper="__('server.legacy_docker_swarm_role_configuration_for')">
                <x-slot:actions>
                    <x-deprecated-badge />
                </x-slot:actions>

                <x-callout type="warning" :title="__('common.docker_swarm_support_is_deprecated')">
                    {{ config('deprecations.swarm') }}
                    <a class="font-medium underline" href="https://coolify.io/docs/knowledge-base/docker/swarm"
                        target="_blank">{{ __('server.read_the_migration_guidance') }}</a>
                </x-callout>

                @if (!$canUseSwarm)
                    <x-callout type="info" :title="__('server.unavailable_for_new_teams')" class="mt-4">
                        {{ __('server.docker_swarm_cannot_be_enabled_because') }}
                    </x-callout>
                @endif

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <x-forms.listbox canGate="update" :canResource="$server" id="isSwarmManager" :label="__('server.manager_role')"
                        :helper="__('server.managers_control_scheduling_and_cluster_state')" onChange="instantSave"
                        :options="[
                            ['value' => false, 'label' => __('server.not_a_swarm_manager')],
                            ['value' => true, 'label' => __('server.swarm_manager')],
                        ]"
                        :disabled="!$canUseSwarm || $server->settings->is_swarm_worker || !auth()->user()->can('update', $server)" />
                    <x-forms.listbox canGate="update" :canResource="$server" id="isSwarmWorker" :label="__('server.worker_role')"
                        :helper="__('server.workers_run_tasks_assigned_by_a')" onChange="instantSave"
                        :options="[
                            ['value' => false, 'label' => __('server.not_a_swarm_worker')],
                            ['value' => true, 'label' => __('server.swarm_worker')],
                        ]"
                        :disabled="!$canUseSwarm || $server->settings->is_swarm_manager || !auth()->user()->can('update', $server)" />
                </div>
            </x-application.settings-section>
        </div>
    </div>
</div>
