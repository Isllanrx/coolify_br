<div>
    @if ($unsupported)
        <x-empty :title="__('database.restore_is_not_supported')"
            :description="__('database.this_database_type_does_not_currently')"
            icon-name="database" size="sm" />
    @elseif (str($resourceStatus)->startsWith('running'))
        <livewire:project.database.import-form :resource="$resource" wire:key="database-import-form-{{ $resourceUuid }}" />
    @else
        <x-empty :title="__('database.start_the_database_first')"
            :description="__('database.the_database_must_be_running_before')"
            icon-name="database" size="sm" />
    @endif
</div>
