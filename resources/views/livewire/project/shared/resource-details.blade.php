<div class="w-full max-h-[70vh] overflow-y-auto pr-1 pt-1">
    <div class="flex flex-col gap-6">
        <div>
            <h3>{{ __('common.resource') }}</h3>
            <div class="pt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                <x-forms.copy-input :label="__('common.name')" :text="$resource->name ?? ''" />
                <x-forms.copy-input :label="__('common.uuid')" :text="$resource->uuid ?? ''" />
            </div>
        </div>

        @if ($environment_uuid)
            <div>
                <h3>{{ __('common.environment') }}</h3>
                <div class="pt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <x-forms.copy-input :label="__('common.name')" :text="$environment_name ?? ''" />
                    <x-forms.copy-input :label="__('common.uuid')" :text="$environment_uuid" />
                </div>
            </div>
        @endif

        @if ($project_uuid)
            <div>
                <h3>{{ __('common.project') }}</h3>
                <div class="pt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <x-forms.copy-input :label="__('common.name')" :text="$project_name ?? ''" />
                    <x-forms.copy-input :label="__('common.uuid')" :text="$project_uuid" />
                </div>
            </div>
        @endif

        @if ($server_uuid)
            <div>
                <h3>{{ __('common.server') }}</h3>
                <div class="pt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <x-forms.copy-input :label="__('common.name')" :text="$server_name ?? ''" />
                    <x-forms.copy-input :label="__('common.uuid')" :text="$server_uuid" />
                </div>
            </div>
        @endif

        @if (! empty($stack_applications) || ! empty($stack_databases))
            <div>
                <h3>{{ __('project.stack_sub_resources') }}</h3>
                <div class="pt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($stack_applications as $item)
                        <x-forms.copy-input :label="__('project.application_name', ['name' => $item['name']])" :text="$item['uuid']" />
                    @endforeach
                    @foreach ($stack_databases as $item)
                        <x-forms.copy-input :label="__('project.database_name_2', ['name' => $item['name']])" :text="$item['uuid']" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
