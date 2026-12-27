<form class="flex w-full flex-col gap-4" wire:submit="submit">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-forms.input :placeholder="__('project.database_cleanup')" id="name" :label="__('common.name')" />
        <x-forms.input :placeholder="__('common.0_0_or_daily')"
            :helper="__('project.use_every_minute_hourly_daily_weekly', ['serverTimezone' => $serverTimezone])"
            id="frequency" :label="__('common.schedule')" />
    </div>

    <x-forms.input :placeholder="__('project.php_artisan_schedule_run')" id="command" :label="__('project.command')" />
    <x-forms.checkbox id="useShell" :label="__('project.run_in_a_shell')"
        helper="Run the command with <span class='font-mono'>sh -c</span>, so you can use variables, pipes, and redirects. Turn it off for containers without a shell (distroless or scratch images): Coolify then splits the command into arguments and runs it directly." />

    <div class="grid gap-4 sm:grid-cols-2">
        <x-forms.input type="number" placeholder="300" id="timeout"
            :helper="__('project.maximum_execution_time_from_60_to')" :label="__('common.timeout_seconds')" />
        @if ($type === 'application' && $containerNames->count() > 1)
            <x-forms.listbox id="container" :label="__('common.container')"
                :options="$containerNames->map(fn ($containerName) => [
                    'value' => $containerName,
                    'label' => $containerName,
                ])->values()->all()" />
        @elseif ($type === 'service')
            <x-forms.listbox id="container" :label="__('common.container')"
                :options="$containerNames->map(fn ($containerName) => [
                    'value' => $containerName,
                    'label' => $containerName,
                ])->values()->all()" />
        @else
            <x-forms.input placeholder="php" id="container"
                :helper="__('project.leave_empty_when_the_resource_only')" :label="__('common.container')" />
        @endif
    </div>

    <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
        <x-forms.button @click="modalOpen=false" type="submit">
            {{ __('project.add_task') }}
        </x-forms.button>
    </div>
</form>
