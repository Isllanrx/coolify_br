<form wire:submit="submit">
    <x-unsaved-bar action="submit" targets="maintenancePage" />
    <x-application.settings-section id="maintenance-section" :title="__('project.maintenance_mode')"
        :helper="__('project.show_a_maintenance_page_with_a')">
        @if ($this->isSupported)
            <x-slot:badges>
                {{-- The inline wrapper puts the badge text on the same line as the title text. --}}
                <span>
                    @if ($isMaintenanceEnabled)
                        <x-status-badge label="On" type="success" />
                    @else
                        <x-status-badge :label="__('common.off')" type="neutral" />
                    @endif
                </span>
            </x-slot:badges>
            @can('update', $resource)
                <x-slot:actions>
                    <x-modal-confirmation wire:key="maintenance-toggle-{{ $isMaintenanceEnabled ? 'on' : 'off' }}"
                        :ignoreWire="false" submitAction="toggleMaintenance" :confirmWithText="false"
                        :confirmWithPassword="false" :isErrorButton="! $isMaintenanceEnabled"
                        :title="$isMaintenanceEnabled ? 'Disable maintenance mode?' : 'Enable maintenance mode?'"
                        :buttonTitle="$isMaintenanceEnabled ? 'Disable maintenance' : 'Enable maintenance'"
                        :step2ButtonText="$isMaintenanceEnabled ? 'Disable maintenance' : 'Enable maintenance'"
                        :warningMessage="$isMaintenanceEnabled
                            ? 'Visitors can reach this resource again right away.'
                            : 'Visitors cannot reach this resource until you disable maintenance mode.'"
                        :actions="$isMaintenanceEnabled
                            ? ['All domains of this resource serve the resource again.']
                            : ['All domains of this resource show the maintenance page with a 503 status.', 'The containers keep running.']" />
                </x-slot:actions>
            @endcan
            <div class="flex flex-col gap-4">
                <x-forms.textarea canGate="update" :canResource="$resource" id="maintenancePage" rows="10" monospace
                    :label="__('project.custom_maintenance_page_html')"
                    :placeholder="__('project.leave_empty_to_use_the_coolify')"
                    :helper="__('project.one_self_contained_html_file_max', ['value' => \App\Models\Server::PROXY_ERROR_PAGE_MAX_BYTES / 1024])" />
                @can('update', $resource)
                    <div class="flex gap-2">
                        <x-forms.button type="button" wire:click="resetMaintenancePage">{{ __('common.reset_to_default') }}</x-forms.button>
                    </div>
                @endcan
            </div>
        @else
            <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ __('project.maintenance_mode_needs_a_traefik_or') }}</p>
        @endif
    </x-application.settings-section>
</form>
