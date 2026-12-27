<div>
    @php
        $resourceLabel = match ($resource?->type()) {
            'application' => 'application',
            'service' => 'service',
            'service-application' => 'service application',
            'service-database' => 'service database',
            default => 'resource',
        };
    @endphp
    @if ($resource && !data_get($resource, 'destination.server')?->isFunctional())
        <x-callout type="warning" :title="__('common.server_is_not_reachable')" class="mb-4">
            {{ __('project.coolify_cannot_stop_or_remove_docker') }} {{ $resourceLabel }}
            {{ __('project.from_coolify_only_its_containers_volumes') }}
        </x-callout>
    @endif
    <x-application.settings-section id="danger-zone-section" :title="__('common.danger_zone_2')"
        :helper="__('project.destructive_resource_actions_cannot_be_undone')">
        @if (in_array($resource?->type(), ['standalone-redis', 'standalone-keydb', 'standalone-dragonfly']))
            <x-danger-zone :title="__('project.flush_all_data')" class="mb-4">
                <p>
                    {!! __('project.permanently_remove_every_key_from_name', ['name' => '<strong class="font-semibold text-black dark:text-fg">'.e($resourceName).'</strong>']) !!}
                </p>
                <x-slot:action>
                    <x-modal-confirmation :title="__('project.flush_all_data_2')" :buttonTitle="__('project.flush_all_data')" isErrorButton
                        submitAction="flush" :actions="[__('project.permanently_remove_every_key_from_every')]"
                        confirmationText="{{ $resourceName }}"
                        confirmationLabel="Enter the database name to confirm flushing all data"
                        :shortConfirmationLabel="__('project.database_name')" :disabled="auth()->user()->cannot('manage', $resource)"
                        disabledTooltip="You do not have permission to flush this database." />
                </x-slot:action>
            </x-danger-zone>
        @endif
        <x-danger-zone :title="__('project.delete_resourcelabel', ['resourceLabel' => $resourceLabel])">
                    <p>
                        {!! __('project.permanently_delete_name_stop_its_containers', ['name' => '<strong class="font-semibold text-black dark:text-fg">'.e($resourceName).'</strong>']) !!}
                    </p>
                    <ul class="space-y-1 text-xs">
                        <li>{{ __('project.active_deployments_will_be_stopped') }}</li>
                        <li>{{ __('project.selected_volumes_and_stored_data_may') }}</li>
                        <li>{{ __('project.this') }} {{ $resourceLabel }} {{ __('project.cannot_be_restored_from_coolify_after') }}</li>
                    </ul>
                <x-slot:action>
                    @if ($canDelete)
                        <x-modal-confirmation :title="__('project.delete_resourcelabel_2', ['resourceLabel' => $resourceLabel])"
                            :buttonTitle="__('project.delete_resourcelabel', ['resourceLabel' => $resourceLabel])"
                            isErrorButton submitAction="delete" :checkboxes="$checkboxes"
                            :actions="[__('project.permanently_delete_this_resource_and_its')]"
                            confirmationText="{{ $resourceName }}"
                            confirmationLabel="Enter the resource name to confirm permanent deletion"
                            :shortConfirmationLabel="__('project.resource_name')" />
                    @else
                        <x-forms.button isError disabled :tooltip="__('project.you_do_not_have_permission_to_delete')">
                            {{ __('common.delete') }} {{ $resourceLabel }}
                        </x-forms.button>
                    @endif
                </x-slot:action>
        </x-danger-zone>

        @if (!$canDelete)
            <div class="mt-4">
                <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                    {{ __('project.contact_a_team_administrator_if_this') }}
                </x-callout>
            </div>
        @endif
    </x-application.settings-section>
</div>
