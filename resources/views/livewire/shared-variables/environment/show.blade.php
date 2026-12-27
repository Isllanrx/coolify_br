<div>
    <x-slot:title>
        {{ __('common.environment_variables') }} | Coolify
    </x-slot>

    <x-shared-variables.editor :resource="$environment"
        :variables="$environment->environment_variables" type="environment"
        title="{{ $project->name }} / {{ $environment->name }}"
        :view="$view" :variablesLabel="__('shared_variables.environment_shared_variables')" />
</div>
