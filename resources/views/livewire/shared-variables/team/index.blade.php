<div>
    <x-slot:title>
        {{ __('team.team_variables') }} | Coolify
    </x-slot>

    <x-shared-variables.editor :resource="$team" :variables="$team->environment_variables"
        type="team" :title="__('team.team_variables_2')" :view="$view" :variablesLabel="__('team.team_shared_variables')" />
</div>
