<form wire:submit="submit" class="application-settings-form flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section id="cpu-limits-section" :title="__('project.cpu')"
        :helper="__('project.limit_cpu_capacity_affinity_and_scheduling')">
        <x-slot:actions>
            <a class="button" target="_blank" rel="noopener noreferrer"
                href="https://docs.docker.com/engine/containers/resource_constraints/#cpu">
                {{ __('project.docker_cpu_constraints') }}
                <x-reicon name="external-link" class="size-3.5" />
            </a>
        </x-slot:actions>
        <div class="grid gap-4 md:grid-cols-3">
            <x-forms.input canGate="update" :canResource="$resource" placeholder="1.5"
                :helper="__('project.set_to_0_to_use_all')"
                :label="__('common.cpu_limit')" id="limitsCpus" />
            <x-forms.input canGate="update" :canResource="$resource" placeholder="0-2"
                :helper="__('project.restrict_execution_to_specific_cores_for')"
                :label="__('project.cpu_set')" id="limitsCpuset" />
            <x-forms.input canGate="update" :canResource="$resource" placeholder="1024"
                :helper="__('project.relative_cpu_scheduling_weight_docker_uses')"
                :label="__('project.cpu_weight')" id="limitsCpuShares" />
        </div>
    </x-application.settings-section>

    <x-application.settings-section id="memory-limits-section" :title="__('common.memory')"
        :helper="__('project.set_hard_and_soft_memory_limits')">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-forms.input canGate="update" :canResource="$resource"
                :helper="__('project.soft_reservation_used_when_the_host')"
                :label="__('project.memory_reservation')" id="limitsMemoryReservation" />
            <x-forms.input canGate="update" :canResource="$resource"
                :helper="__('project.maximum_memory_available_to_the_container')"
                :label="__('common.memory_limit')" id="limitsMemory" />
            <x-forms.input canGate="update" :canResource="$resource"
                :helper="__('project.combined_memory_and_swap_allowance_use')"
                :label="__('project.memory_and_swap_limit')" id="limitsMemorySwap" />
            <x-forms.input canGate="update" :canResource="$resource"
                :helper="__('project.controls_how_aggressively_anonymous_memory_is')"
                type="number" min="0" max="100" :label="__('project.swappiness')" id="limitsMemorySwappiness" />
        </div>
        <p class="mt-4 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
            {!! __('project.accepted_units_are_b_k_m') !!}
        </p>
    </x-application.settings-section>
</form>
