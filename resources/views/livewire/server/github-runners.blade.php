<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.github_runners') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="github-runners" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            @if (! $server->canBuildApplications())
                <x-application.settings-section id="github-runners-section" :title="__('common.github_actions_runners')"
                    :helper="__('server.each_workflow_job_runs_in_a')">
                    <x-slot:actions>
                        <x-experimental-badge />
                        <a class="button" href="{{ route('server.show', ['server_uuid' => $server->uuid]) }}"
                            {{ wireNavigate() }}>
                            {{ __('server.general_settings') }}
                            <x-external-link />
                        </a>
                    </x-slot:actions>
                    <x-empty size="sm" :title="__('server.this_server_is_not_enabled_for')"
                        :description="__('server.github_actions_runners_need_the_builds')"
                        icon-name="play-circle" />
                </x-application.settings-section>
            @elseif ($this->githubApps->isEmpty())
                <x-callout type="info" :title="__('server.no_organization_github_app')">
                    {{ __('server.runners_are_registered_at_organization_level') }}
                </x-callout>
            @elseif (! $this->config?->is_enabled)
                <x-application.settings-section id="github-runners-section" :title="__('common.github_actions_runners')"
                    :helper="__('server.each_workflow_job_runs_in_a')">
                    <x-slot:actions>
                        <x-experimental-badge />
                    </x-slot:actions>
                    <x-empty size="sm" :title="__('server.runners_are_disabled')"
                        :description="__('server.enable_runners_to_take_github_actions')"
                        icon-name="play-circle">
                        <x-slot:contents>
                            @if ($server->isBuildServer())
                                <x-forms.button canGate="update" :canResource="$server" isHighlighted
                                    wire:click="toggleEnabled" wire:loading.attr="disabled" wire:target="toggleEnabled">
                                    {{ __('server.enable_runners') }}
                                </x-forms.button>
                            @else
                                <x-modal-confirmation :title="__('server.enable_runners_on_this_server')"
                                    submitAction="toggleEnabled" :confirmWithText="false"
                                    :confirmWithPassword="false" :step2ButtonText="__('server.enable_runners')"
                                    :warningMessage="__('server.this_server_also_runs_your_resources')"
                                    :actions="[__('server.workflow_jobs_of_the_github_organization')]">
                                    <x-slot:trigger>
                                        <x-forms.button type="button" canGate="update" :canResource="$server" isHighlighted>
                                            {{ __('server.enable_runners') }}
                                        </x-forms.button>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            @endif
                        </x-slot:contents>
                    </x-empty>
                </x-application.settings-section>
            @else
                <form wire:submit="submit" class="contents">
                    <x-unsaved-bar action="submit"
                        targets="githubAppId,labels,maxRunners,dockerMode,runnerImage,cpuLimit,memoryLimit,capacityWaitTimeout,idleTimeout,jobTimeout,isDedicated,allowPullRequests" />
                    <x-application.settings-section id="github-runners-section" :title="__('common.github_actions_runners')"
                        :helper="__('server.each_workflow_job_runs_in_a_new')">
                        <x-slot:actions>
                            <x-experimental-badge />
                            @can('update', $server)
                                <x-forms.button wire:click="toggleEnabled" wire:loading.attr="disabled"
                                    wire:target="toggleEnabled">
                                    {{ __('server.disable_runners') }}
                                </x-forms.button>
                            @endcan
                        </x-slot:actions>

                        @if (! $server->isBuildServer())
                            <x-callout type="warning" :title="__('server.runners_share_this_server_with_your')" class="mb-4">
                                {{ __('server.workflow_jobs_use_the_same_cpu') }}
                            </x-callout>
                        @endif
                        <div x-cloak x-show="$wire.dockerMode === 'dind'">
                            <x-callout type="warning" :title="__('server.use_only_for_trusted_repositories')">
                                {{ __('server.in_the_privileged_docker_mode_a') }}
                            </x-callout>
                        </div>
                        <div x-cloak x-show="$wire.allowPullRequests" class="mt-4">
                            <x-callout type="warning" :title="__('server.pull_request_jobs_run_on_this')">
                                {{ __('server.in_a_public_repository_anyone_can') }}
                            </x-callout>
                        </div>

                        @if ($this->selectedApp && $this->selectedApp->missingRunnerRequirements() !== [])
                            <x-callout type="danger" :title="__('server.the_github_app_is_not_ready')" class="mt-4">
                                {{ __('server.update_the_app_on_github_then') }}
                                <ul class="mt-1 list-disc pl-4">
                                    @foreach ($this->selectedApp->missingRunnerRequirements() as $requirement)
                                        <li>{{ $requirement }}</li>
                                    @endforeach
                                </ul>
                                @can('view', $this->selectedApp)
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <a href="{{ getPermissionsPath($this->selectedApp) }}" class="button"
                                            target="_blank" rel="noopener noreferrer">
                                            {{ __('common.update_on_github') }}
                                            <x-external-link />
                                        </a>
                                        <a href="{{ route('source.github.permissions', ['github_app_uuid' => $this->selectedApp->uuid]) }}"
                                            class="button" {{ wireNavigate() }}>
                                            {{ __('server.open_app_permissions') }}
                                        </a>
                                    </div>
                                @endcan
                            </x-callout>
                        @endif

                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <x-forms.listbox id="githubAppId" :label="__('common.github_app')" required canGate="update"
                                :canResource="$server" :options="$this->githubApps
                                    ->map(fn($app) => ['value' => $app->id, 'label' => $app->name . ' (' . $app->organization . ')'])
                                    ->values()
                                    ->all()"
                                :helper="__('server.organization_github_app_that_receives_the')" />
                            <x-forms.input id="labels" :label="__('common.labels')" required canGate="update" :canResource="$server"
                                placeholder="coolify"
                                :helper="__('server.comma_separated_custom_labels_coolify_also')" />
                            @if ($server->isBuildServer())
                                <x-forms.listbox id="isDedicated" :label="__('server.application_builds')" canGate="update"
                                    :canResource="$server" :options="[
                                        ['value' => false, 'label' => __('server.also_build_applications')],
                                        ['value' => true, 'label' => __('server.dedicated_to_runners')],
                                    ]"
                                    :helper="__('server.dedicated_servers_are_not_used_for')" />
                            @endif
                            <x-forms.listbox id="allowPullRequests" :label="__('server.pull_request_jobs')" canGate="update"
                                :canResource="$server" :options="[
                                    ['value' => false, 'label' => __('server.refuse_pull_request_jobs')],
                                    ['value' => true, 'label' => __('server.run_pull_request_jobs')],
                                ]"
                                :helper="__('server.runners_fail_jobs_that_a_pull')" />
                        </div>
                    </x-application.settings-section>

                    <x-application.settings-section id="github-runners-resources-section" :title="__('common.resources')"
                        :helper="__('server.limits_apply_to_the_runner_container')">
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input id="maxRunners" type="number" min="1" max="32" :label="__('server.parallel_runners')"
                                required canGate="update" :canResource="$server"
                                :helper="__('server.jobs_wait_in_the_queue_when')" />
                            <x-forms.input id="cpuLimit" :label="__('common.cpu_limit')" placeholder="2" canGate="update"
                                :canResource="$server" :helper="__('server.number_of_cpus_for_each_runner')" />
                            <x-forms.input id="memoryLimit" :label="__('common.memory_limit')" placeholder="4g" canGate="update"
                                :canResource="$server" :helper="__('server.memory_for_each_runner_for_example')" />
                            <x-forms.listbox id="dockerMode" :label="__('server.docker_in_jobs')" canGate="update"
                                :canResource="$server" :options="[
                                    ['value' => 'dind', 'label' => __('server.docker_privileged_full_host_access')],
                                    ['value' => 'sysbox', 'label' => __('server.isolated_docker_sysbox')],
                                    ['value' => 'none', 'label' => __('server.no_docker_isolated_no_container_actions')],
                                ]"
                                :helper="__('server.docker_each_job_gets_a_private')" />
                            <x-forms.input id="runnerImage" :label="__('server.runner_image')" canGate="update" :canResource="$server"
                                :placeholder="config('constants.github_runner.image')"
                                :helper="__('server.empty_uses_the_latest_official_runner')" />
                        </div>
                        <div x-cloak x-show="$wire.dockerMode === 'sysbox'" class="mt-4">
                            <livewire:server.sysbox-status :server="$server" />
                        </div>
                    </x-application.settings-section>

                    <x-application.settings-section id="github-runners-timeouts-section" :title="__('server.timeouts')"
                        :helper="__('server.all_values_are_in_minutes')">
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input id="capacityWaitTimeout" type="number" min="1" max="1440"
                                :label="__('server.queue_wait')" required canGate="update" :canResource="$server"
                                :helper="__('server.a_job_that_waits_longer_for')" />
                            <x-forms.input id="idleTimeout" type="number" min="1" max="1440" :label="__('server.idle_runner')"
                                required canGate="update" :canResource="$server"
                                :helper="__('server.a_runner_that_gets_no_job')" />
                            <x-forms.input id="jobTimeout" type="number" min="1" max="7200" :label="__('server.job')" required
                                canGate="update" :canResource="$server"
                                :helper="__('server.a_job_that_runs_longer_is')" />
                        </div>
                    </x-application.settings-section>
                </form>
                @can('update', $server)
                    <x-process-dialog @sysbox-install-started.window="processDialogOpen = true" closeWithX size="xl">
                        <x-slot:title>{{ __('server.sysbox_installation_logs') }}</x-slot:title>
                        <x-slot:content>
                            <livewire:activity-monitor fullHeight />
                        </x-slot:content>
                    </x-process-dialog>
                @endcan
            @endif

            @if ($server->canBuildApplications() && $this->config?->is_enabled)
                <x-application.settings-section id="github-runners-executions-section" :title="__('server.runner_history')"
                    :helper="__('server.queued_jobs_active_runners_and_their')" flush>
                    <livewire:server.github-runner-executions :server="$server" />
                </x-application.settings-section>
            @endif
        </div>
    </div>
</div>
