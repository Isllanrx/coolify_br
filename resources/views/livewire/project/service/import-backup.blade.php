<div class="flex flex-col gap-6">
    @if ($this->databases->isEmpty())
        <x-empty :title="__('service.no_compatible_databases')"
            :description="__('service.this_service_does_not_contain_a')"
            icon-name="database" size="sm" />
    @else
        @if ($this->databases->count() > 1)
            <div class="max-w-sm">
                <x-forms.listbox id="selectedDatabaseUuid" :label="__('common.database')" live required canGate="update"
                    :canResource="$service" :placeholder="__('service.select_a_database')"
                    :options="$this->databases->map(fn ($database) => [
                        'value' => $database->uuid,
                        'label' => $database->human_name ?: $database->name,
                    ])->all()" />
            </div>
        @endif

        @if ($this->selectedDatabase)
            <livewire:project.database.import :resource="$this->selectedDatabase"
                :key="'service-import-' . $this->selectedDatabase->uuid" />
        @endif
    @endif
</div>
