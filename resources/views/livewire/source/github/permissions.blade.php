            <div class="application-settings-form flex flex-col gap-6">
                <x-application.settings-section :title="__('common.permissions')"
                    :description="__('source.github_permissions_currently_granted_to_this')">
                    <x-slot:actions>
                        @can('view', $github_app)
                            @can('update', $github_app)
                                <x-forms.button type="button" wire:click.prevent="checkPermissions">
                                    <x-reicon name="refresh" class="size-3.5" />
                                    {{ __('source.refetch') }}
                                </x-forms.button>
                            @endcan
                            <a href="{{ getPermissionsPath($github_app) }}" class="button">
                                {{ __('common.update_on_github') }}
                                <x-external-link />
                            </a>
                        @endcan
                    </x-slot:actions>

                    <div class="grid gap-4 lg:grid-cols-3">
                        <x-forms.input canGate="view" :canResource="$github_app" id="contents"
                            :helper="__('source.read_access_is_mandatory')" :label="__('common.contents')" readonly placeholder="N/A" />
                        <x-forms.input canGate="view" :canResource="$github_app" id="metadata"
                            :helper="__('source.read_access_is_mandatory')" :label="__('source.metadata')" readonly placeholder="N/A" />
                        <x-forms.input canGate="view" :canResource="$github_app" id="pullRequests"
                            :helper="__('source.write_access_is_needed_for_preview')"
                            :label="__('common.pull_requests')" readonly placeholder="N/A" />
                    </div>
                </x-application.settings-section>

                @php($missingDeploymentRequirements = $github_app->missingDeploymentRequirements())
                <x-application.settings-section :title="__('source.github_deployments')"
                    :description="__('source.coolify_creates_a_github_deployment_for')">
                    <div class="grid gap-4 lg:grid-cols-3">
                        <x-forms.input canGate="view" :canResource="$github_app"
                            :label="__('common.deployments')" readonly placeholder="N/A" :value="$github_app->deployments"
                            :helper="__('source.repository_permission_write_access_is_needed')" />
                    </div>
                    @if ($missingDeploymentRequirements !== [])
                        <x-callout type="info" :title="__('source.not_ready_for_github_deployments')" class="mt-4">
                            {{ __('source.update_the_app_on_github_then') }}
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($missingDeploymentRequirements as $requirement)
                                    <li>{{ $requirement }}</li>
                                @endforeach
                            </ul>
                            @can('view', $github_app)
                                <div class="mt-2">
                                    <a href="{{ getPermissionsPath($github_app) }}" class="button" target="_blank"
                                        rel="noopener noreferrer">
                                        {{ __('common.update_on_github') }}
                                        <x-external-link />
                                    </a>
                                </div>
                            @endcan
                        </x-callout>
                    @endif
                </x-application.settings-section>

                @php($missingRunnerRequirements = $github_app->missingRunnerRequirements())
                <x-application.settings-section :title="__('common.github_actions_runners')"
                    :description="__('source.your_servers_can_run_the_organizations')">
                    <div class="grid gap-4 lg:grid-cols-3">
                        <x-forms.input canGate="view" :canResource="$github_app"
                            :label="__('source.self_hosted_runners')" readonly placeholder="N/A"
                            :value="$github_app->organization_self_hosted_runners"
                            :helper="__('source.organization_permission_write_access_is_needed')" />
                        <x-forms.input canGate="view" :canResource="$github_app"
                            :label="__('common.actions')" readonly placeholder="N/A" :value="$github_app->actions"
                            :helper="__('source.repository_permission_read_access_is_needed')" />
                        <x-forms.input canGate="view" :canResource="$github_app"
                            :label="__('source.webhook_events')" readonly placeholder="N/A"
                            :value="implode(', ', $github_app->webhook_events ?? [])"
                            :helper="__('source.refetch_to_update_this_list_after')" />
                    </div>
                    @if ($missingRunnerRequirements !== [])
                        <x-callout type="info" :title="__('source.not_ready_for_runners')" class="mt-4">
                            {{ __('source.update_the_app_on_github_then') }}
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($missingRunnerRequirements as $requirement)
                                    <li>{{ $requirement }}</li>
                                @endforeach
                            </ul>
                            @can('view', $github_app)
                                <div class="mt-2">
                                    <a href="{{ getPermissionsPath($github_app) }}" class="button" target="_blank"
                                        rel="noopener noreferrer">
                                        {{ __('common.update_on_github') }}
                                        <x-external-link />
                                    </a>
                                </div>
                            @endcan
                        </x-callout>
                    @endif
                </x-application.settings-section>
            </div>
