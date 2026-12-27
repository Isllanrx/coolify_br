<form wire:submit="submit" class="application-settings-form flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section :title="__('application.swarm_configuration')"
        :description="__('application.legacy_placement_and_replica_settings_for')">
        <x-slot:actions>
            <x-deprecated-badge />
        </x-slot:actions>

        <x-callout type="warning" :title="__('common.deprecated')">
            {{ config('deprecations.swarm') }}
        </x-callout>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <x-forms.input id="swarmReplicas" :label="__('application.replicas')" required canGate="update"
                :canResource="$application" />
            <x-forms.listbox canGate="update" :canResource="$application" id="isSwarmOnlyWorkerNodes" :label="__('application.node_placement')" live onChange="instantSave"
                :disabled="! auth()->user()->can('update', $application)" :options="[
                    ['value' => true, 'label' => __('application.worker_nodes_only')],
                    ['value' => false, 'label' => __('application.manager_and_worker_nodes')],
                ]" />
            <div class="lg:col-span-2">
                <x-forms.textarea id="swarmPlacementConstraints" rows="8" :label="__('application.custom_placement_constraints')"
                    :placeholder="__('application.placement_constraints_node_role_worker')" canGate="update" :canResource="$application" />
            </div>
        </div>
    </x-application.settings-section>
</form>
