<div>
    <x-slot:title>
        {{ __('project.project_variables') }} | Coolify
    </x-slot>

    <x-shared-variables.editor :resource="$project" :variables="$project->environment_variables"
        type="project" title="{{ $project->name }}" :view="$view" :variablesLabel="__('project.project_shared_variables')" />
</div>
