<div x-data="{ activeSection: 'general' }" class="flex min-w-0 flex-col gap-6">
    <nav aria-label="{{ __('project.scheduled_task_sections') }}"
        class="flex min-w-0 flex-wrap gap-1 border-b border-neutral-200 pb-2 dark:border-white/[0.08]">
        @foreach (['general' => 'General', 'executions' => 'Executions', ...(auth()->user()->can('update', $resource) ? ['danger' => __('common.danger_zone')] : [])] as $sectionKey => $sectionLabel)
            <button type="button" @click="activeSection = '{{ $sectionKey }}'"
                :class="activeSection === '{{ $sectionKey }}'
                    ? 'bg-coollabs/10 text-coollabs ring-1 ring-coollabs/25 dark:bg-brand/15 dark:text-brand-light dark:ring-brand-light/25'
                    : 'text-neutral-500 hover:bg-black/5 hover:text-neutral-900 dark:text-fg-dim dark:hover:bg-white/[0.06] dark:hover:text-fg'"
                class="inline-flex h-8 shrink-0 cursor-pointer items-center rounded-md px-3 text-[13px] font-medium transition-colors">
                {{ $sectionLabel }}
            </button>
        @endforeach
    </nav>

    @if (! $isEnabled && $task->disabled_reason)
        <x-callout type="danger" :title="__('project.disabled_because_it_keeps_failing')">
            {{ __('project.disabled_reason_fix_the_task_then', ['disabled_reason' => $task->disabled_reason]) }}
        </x-callout>
    @endif

    <form x-show="activeSection === 'general'" wire:submit="submit" class="application-settings-form flex flex-col">
        <x-unsaved-bar action="submit" />
        <x-application.settings-section id="task-configuration-section" :title="__('project.task_configuration')"
            :helper="__('project.configure_when_this_task_runs_and')">
            <x-slot:actions>
                @if ($resource->isRunning())
                    @can('update', $resource)
                        <x-forms.button type="button" wire:click="executeNow">
                            {{ __('project.execute_now') }}
                        </x-forms.button>
                    @endcan
                @endif
                @can('update', $resource)
                    <x-forms.button type="button" wire:click="toggleEnabled" :isHighlighted="!$isEnabled">
                        {{ $isEnabled ? __('common.disable') : __('common.enable') }}
                    </x-forms.button>
                @endcan
            </x-slot:actions>

            <div class="grid gap-4 md:grid-cols-2">
                <x-forms.input canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)" :placeholder="__('common.name')" id="name"
                    :label="__('common.name')" required />
                <x-forms.input canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)"
                    :placeholder="__('common.0_0_or_daily')" id="frequency" :label="__('common.schedule')"
                    :helper="__('project.use_every_minute_hourly_daily_weekly', ['serverTimezone' => $serverTimezone])"
                    required />
                <x-forms.input canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)" type="number"
                    placeholder="300" id="timeout" :helper="__('project.maximum_execution_time_from_60_to')"
                    :label="__('common.timeout_seconds')" required />
                <x-forms.input canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)" placeholder="php"
                    :helper="__('project.leave_empty_when_the_resource_only')" id="container"
                    label="{{ $type === 'service' ? __('common.service') : __('common.container') }}" />
            </div>
            <div class="mt-4">
                <x-forms.input canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)"
                    :placeholder="__('project.php_artisan_schedule_run')" id="command" :label="__('project.command')" required />
            </div>
            <div class="mt-2 md:w-1/2">
                <x-forms.checkbox canGate="update" :canResource="$resource" :disabled="!auth()->user()->can('update', $resource)"
                    id="useShell" :label="__('project.run_in_a_shell')"
                    helper="Run the command with <span class='font-mono'>sh -c</span>, so you can use variables, pipes, and redirects. Turn it off for containers without a shell (distroless or scratch images): Coolify then splits the command into arguments and runs it directly." />
            </div>
        </x-application.settings-section>
    </form>

    <x-application.settings-section x-show="activeSection === 'executions'" x-cloak id="task-executions-section" :title="__('common.recent_executions')"
        :helper="__('project.execution_history_refreshes_automatically_while_a')" flush>
        <livewire:project.shared.scheduled-task.executions :taskId="$task->id" />
    </x-application.settings-section>

    @can('update', $resource)
        <div x-show="activeSection === 'danger'" x-cloak class="application-settings-form">
            <x-application.settings-section :title="__('project.delete_scheduled_task')"
                :description="__('project.permanently_remove_this_task_and_its')">
                <x-danger-zone :title="__('common.this_action_cannot_be_undone')">
                    <p>{{ __('project.the_task_stops_running_and_cannot') }}</p>
                    <x-slot:action>
                        <x-modal-confirmation :title="__('project.delete_scheduled_task_2')" isErrorButton :buttonTitle="__('project.delete_task')"
                            submitAction="delete({{ $task->id }})"
                            :actions="[__('project.the_selected_scheduled_task_will_be')]"
                            confirmationText="{{ $task->name }}"
                            confirmationLabel="Enter the scheduled task name to confirm deletion"
                            :shortConfirmationLabel="__('project.task_name')" :confirmWithPassword="false"
                            step2ButtonText="Permanently delete" />
                    </x-slot:action>
                </x-danger-zone>
            </x-application.settings-section>
        </div>
    @endcan
</div>
