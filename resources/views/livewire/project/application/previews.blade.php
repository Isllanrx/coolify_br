<div class="flex flex-col gap-6">
    @if ($application->git_based())
        @php
            $canUpdate = auth()->user()->can('update', $application);
        @endphp
        <x-application.settings-section id="preview-settings-section" :title="__('application.preview_settings')"
            :helper="__('application.automatic_pull_request_deployments_and_who')">
            <x-slot:actions>
                @can('update', $application)
                    @if ($application->isGithubAppSource())
                        <x-modal-input :title="__('common.pull_requests')"
                            :subtitle="__('application.load_open_pull_requests_from_github')"
                            :wireIgnore="false" :isLarge="true">
                            <x-slot:content>
                                <x-forms.button wire:click="load_prs">
                                    {{ __('application.load_pull_requests') }}
                                </x-forms.button>
                            </x-slot:content>
                            <x-slot:headerActions>
                                @isset($rate_limit_remaining)
                                    <span class="text-xs text-neutral-500 dark:text-fg-dim">
                                        {{ $rate_limit_remaining }} {{ __('application.requests_remaining') }}
                                    </span>
                                @endisset
                                <x-forms.button wire:click="load_prs">
                                    {{ __('common.refresh') }}
                                </x-forms.button>
                            </x-slot:headerActions>

                            <div class="-m-4" wire:loading.block wire:target="load_prs">
                                <x-skeleton.list :rows="3" :buttons="2" :label="__('application.loading_pull_requests')" />
                            </div>

                            <div class="-m-4" wire:loading.remove wire:target="load_prs">
                                @forelse ($pull_requests as $pull_request)
                                    <div
                                        class="flex flex-col gap-3 border-b border-neutral-200 px-4 py-3.5 last:border-b-0 sm:flex-row sm:items-center dark:border-white/[0.07]">
                                        <div
                                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 font-mono text-xs font-semibold text-neutral-600 ring-1 ring-neutral-200 dark:bg-white/[0.05] dark:text-fg-dim dark:ring-white/[0.07]">
                                            #{{ data_get($pull_request, 'number') }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="truncate text-sm font-semibold text-black dark:text-fg">
                                                {{ data_get($pull_request, 'title') }}
                                            </h4>
                                            @if (str(data_get($pull_request, 'html_url'))->startsWith(['https://', 'http://']))
                                                <a target="_blank"
                                                    class="mt-1 inline-flex items-center gap-1 text-xs text-neutral-500 hover:text-coollabs dark:text-fg-dim dark:hover:text-brand-light"
                                                    href="{{ data_get($pull_request, 'html_url') }}">
                                                    {{ __('application.open_on_github') }}
                                                    <x-external-link />
                                                </a>
                                            @endif
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <x-forms.button
                                                wire:click="add({{ (int) data_get($pull_request, 'number') }}, {{ Js::from(data_get($pull_request, 'html_url')) }})">
                                                {{ __('common.configure') }}
                                            </x-forms.button>
                                            @can('deploy', $application)
                                                <x-forms.button
                                                    wire:click="add_and_deploy({{ (int) data_get($pull_request, 'number') }}, {{ Js::from(data_get($pull_request, 'html_url')) }})">
                                                    {{ __('application.deploy_preview') }}
                                                </x-forms.button>
                                            @endcan
                                        </div>
                                    </div>
                                @empty
                                    <x-empty size="sm" :title="__('application.no_open_pull_requests')"
                                        :description="__('application.no_open_pull_requests_were_found')"
                                        icon-name="sources" />
                                @endforelse
                            </div>
                        </x-modal-input>
                    @endif
                    @if ($isPreviewDeploymentsEnabled)
                        <x-forms.button wire:click="togglePreviewDeployments" wire:target="togglePreviewDeployments">
                            {{ __('application.disable_preview_deployments') }}
                        </x-forms.button>
                    @else
                        <x-forms.button wire:click="togglePreviewDeployments" wire:target="togglePreviewDeployments"
                            isHighlighted>
                            {{ __('application.enable_preview_deployments') }}
                        </x-forms.button>
                    @endif
                @endcan
            </x-slot:actions>

            <div class="w-full">
                <x-forms.listbox id="isPrDeploymentsPublicEnabled" :label="__('application.pr_deployment_access')" onChange="savePreviewSettings"
                    helper="When public, anyone can trigger PR deployments. Otherwise only PRs from branches in the same repository are deployed and fork PRs are blocked. This setting applies only while preview deployments are enabled. When they are disabled, previews that you deploy by hand are deployed as repository members only.<br><br><span class='font-bold'>Docker Compose:</span> with repository members only, a preview of a branch in the same repository deploys the compose file of its PR. Public previews, and previews added by PR number or through the API, deploy the compose file of the base branch.<br><br><span class='font-bold'>Secrets:</span> the code of a fork PR can read all environment variables of its preview. When public, previews do not get preview variables that have the same value as in production (after shared variables are resolved), and shared variables are resolved only in preview variables, not in the compose file. This is not full isolation: the preview runs on the same server as production. Give previews their own values, and do not use production secrets in them."
                    :options="[
                        ['value' => false, 'label' => __('application.repository_members_only')],
                        ['value' => true, 'label' => __('application.public_fork_prs_allowed')],
                    ]" :disabled="! $canUpdate || ! $isPreviewDeploymentsEnabled" />
            </div>
        </x-application.settings-section>
    @endif

    <livewire:project.application.preview.form :application="$application" />

    @if (count($application->additional_servers) > 0)
        <x-callout type="info" :title="__('application.preview_deployment_server')">
            {{ __('application.preview_deployments_run_on') }} {{ $application->destination->server->name }}.
        </x-callout>
    @endif

    @if ($application->build_pack === 'dockerimage')
        <x-application.settings-section id="manual-preview-section" :title="__('common.manual_preview')"
            :helper="__('application.deploy_a_preview_directly_from_a')">
            <form wire:submit.prevent="addDockerImagePreview"
                class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end">
                <x-forms.input id="manualPullRequestId" :label="__('application.preview_id_2')" type="number" min="1"
                    :helper="__('application.a_positive_whole_number_for_example')" />
                <x-forms.input id="manualDockerTag" :label="__('application.docker_tag')"
                    :helper="__('application.for_example_pr_1234')" />
                @can('deploy', $application)
                    <x-forms.button type="submit">{{ __('application.deploy_preview') }}</x-forms.button>
                @endcan
            </form>
        </x-application.settings-section>
    @endif

    <x-application.settings-section id="preview-deployments-section" :title="__('common.preview_deployments_2')"
        :helper="__('application.manage_domains_deployments_logs_and_lifecycle')" flush>
        @forelse (data_get($application, 'previews') as $preview)
            @php
                $previewStatus = str(data_get($preview, 'status'));
                $previewIsStopped = $previewStatus->startsWith('exited');
            @endphp
            <section class="border-b border-neutral-200 p-4 last:border-b-0 dark:border-white/[0.07]"
                wire:key="preview-container-{{ $preview->pull_request_id }}">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 font-mono text-xs font-semibold text-neutral-600 ring-1 ring-neutral-200 dark:bg-white/[0.05] dark:text-fg-dim dark:ring-white/[0.07]">
                            #{{ data_get($preview, 'pull_request_id') }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-semibold text-black dark:text-fg">
                                    {{ __('application.preview_id', ['id' => data_get($preview, 'pull_request_id')]) }}
                                </h4>
                                <x-status-summary :status="data_get($preview, 'status')" :title="__('application.preview_status')" />
                                <x-application.restart-limit-warning :application="$preview" />
                            </div>
                        </div>
                    </div>

                    <div id="preview-header-controls-{{ data_get($preview, 'pull_request_id') }}"
                        class="flex shrink-0 flex-wrap items-center gap-2 lg:justify-end">
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape.window="open = false">
                            <button type="button" class="button gap-1.5" title="{{ __('application.preview_links') }}" @click="open = !open"
                                :aria-expanded="open" aria-haspopup="menu">
                                <x-reicon name="external-link" class="size-3.5 opacity-70" />
                                {{ __('common.links') }}
                                <x-reicon name="chevron-down" class="size-3 opacity-55" />
                            </button>
                            <div x-cloak x-show="open" x-transition.origin.top.right
                                x-anchor.bottom-end.fixed.offset.4="$el.parentElement" class="listbox-panel z-[90]! w-56! min-w-56!"
                                role="menu">
                                @if (!$previewIsStopped && filled(data_get($preview, 'fqdn')))
                                    <a target="_blank" title="{{ __('application.open_preview_in_a_new_tab') }}"
                                        class="listbox-option justify-start! gap-2.5!"
                                        href="{{ data_get($preview, 'fqdn') }}" @click="open = false" role="menuitem">
                                        <x-reicon name="external-link" class="size-3.5 opacity-70" />
                                        <span class="min-w-0 truncate">{{ __('application.open_preview') }}</span>
                                    </a>
                                @endif
                                @if (str(data_get($preview, 'pull_request_html_url'))->startsWith(['https://', 'http://']))
                                    <a target="_blank" title="{{ __('application.open_pull_request_in_a_new') }}"
                                        class="listbox-option justify-start! gap-2.5!"
                                        href="{{ data_get($preview, 'pull_request_html_url') }}" @click="open = false"
                                        role="menuitem">
                                        <x-reicon name="external-link" class="size-3.5 opacity-70" />
                                        <span class="min-w-0 truncate">{{ __('application.open_pull_request') }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if (count($parameters) > 0)
                            <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                                @keydown.escape.window="open = false">
                                <button type="button" class="button gap-1.5" title="{{ __('application.preview_logs') }}" @click="open = !open"
                                    :aria-expanded="open" aria-haspopup="menu">
                                    <x-reicon name="browser-terminal" class="size-3.5 opacity-70" />
                                    {{ __('common.logs') }}
                                    <x-reicon name="chevron-down" class="size-3 opacity-55" />
                                </button>
                                <div x-cloak x-show="open" x-transition.origin.top.right
                                    x-anchor.bottom-end.fixed.offset.4="$el.parentElement" class="listbox-panel z-[90]! w-44! min-w-44!"
                                    role="menu">
                                    <a {{ wireNavigate() }} class="listbox-option justify-start! gap-2.5!"
                                        href="{{ route('project.application.deployment.index', [...$parameters, 'pull_request_id' => data_get($preview, 'pull_request_id')]) }}"
                                        @click="open = false" role="menuitem">
                                        <x-reicon name="graph" class="size-3.5 opacity-70" />
                                        {{ __('common.deployment_logs_2') }}
                                    </a>
                                    <a {{ wireNavigate() }} class="listbox-option justify-start! gap-2.5!"
                                        href="{{ route('project.application.logs', [...$parameters, 'pull_request_id' => data_get($preview, 'pull_request_id')]) }}"
                                        @click="open = false" role="menuitem">
                                        <x-reicon name="browser-terminal" class="size-3.5 opacity-70" />
                                        {{ __('application.runtime_logs') }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                        @keydown.escape.window="open = false">
                        <button type="button" class="button gap-1.5" title="{{ __('application.preview_actions') }}" @click="open = !open"
                            :aria-expanded="open" aria-haspopup="menu">
                            {{ __('common.actions') }}
                            <span class="inline-flex transition-transform" :class="open && 'rotate-180'">
                                <x-reicon name="chevron-down" class="size-3 opacity-55" />
                            </span>
                        </button>
                        <div x-cloak x-show="open" x-transition.origin.top.right
                            x-anchor.bottom-end.fixed.offset.4="$el.parentElement" class="listbox-panel z-[90]! w-max! min-w-52!"
                            role="menu">
                            @can('deploy', $application)
                                <button type="button" class="listbox-option justify-start! gap-2.5!"
                                    wire:click="deploy({{ (int) data_get($preview, 'pull_request_id') }})"
                                    @click="open = false" role="menuitem">
                                    <x-reicon :name="$previewIsStopped ? 'play-circle' : 'refresh'" class="size-3.5 shrink-0 opacity-70" />
                                    {{ $previewIsStopped ? __('common.deploy') : __('application.redeploy') }}
                                </button>
                                <button type="button" class="listbox-option justify-start! gap-2.5!"
                                    wire:click="force_deploy_without_cache({{ (int) data_get($preview, 'pull_request_id') }})"
                                    @click="open = false" role="menuitem">
                                    <x-reicon name="refresh" class="size-3.5 shrink-0 opacity-70" />
                                    {{ $previewIsStopped ? 'Deploy (without cache)' : 'Redeploy (without cache)' }}
                                </button>
                                @if (!$previewIsStopped || auth()->user()->can('delete', $application))
                                    <div class="my-1 border-t border-neutral-200 dark:border-white/[0.08]"></div>
                                @endif
                                @if (!$previewIsStopped)
                                    <button type="button"
                                        class="listbox-option justify-start! gap-2.5! text-error! hover:text-error!"
                                        @click="open = false; document.getElementById('preview-stop-trigger-{{ data_get($preview, 'pull_request_id') }}')?.click()"
                                        role="menuitem">
                                        <x-reicon name="stop" class="size-3.5 shrink-0" />
                                        {{ __('common.stop') }}
                                    </button>
                                @endif
                            @endcan
                            @can('delete', $application)
                                <button type="button"
                                    class="listbox-option justify-start! gap-2.5! text-error! hover:text-error!"
                                    @click="open = false; document.getElementById('preview-delete-trigger-{{ data_get($preview, 'pull_request_id') }}')?.click()"
                                    role="menuitem">
                                    <x-reicon name="trash" class="size-3.5 shrink-0" />
                                    {{ __('common.delete') }}
                                </button>
                            @endcan
                        </div>
                    </div>
                    </div>

                    <div class="hidden" aria-hidden="true">
                        @if (!$previewIsStopped)
                            @can('deploy', $application)
                                <x-modal-confirmation :title="__('application.stop_preview_deployment')" :buttonTitle="__('common.stop')"
                                    submitAction="stop({{ data_get($preview, 'pull_request_id') }})"
                                    :actions="[
                                        __('application.this_preview_deployment_will_be_stopped'),
                                        __('application.all_non_persistent_preview_data_will'),
                                    ]"
                                    :confirmWithText="false" :confirmWithPassword="false"
                                    step2ButtonText="Stop preview deployment">
                                    <x-slot:trigger>
                                        <button id="preview-stop-trigger-{{ data_get($preview, 'pull_request_id') }}"
                                            type="button"></button>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            @endcan
                        @endif
                        @can('delete', $application)
                            <x-modal-confirmation :title="__('application.delete_preview_deployment')" :buttonTitle="__('common.delete')"
                                isErrorButton submitAction="delete({{ data_get($preview, 'pull_request_id') }})"
                                :actions="[__('application.all_containers_for_this_preview_deployment')]"
                                confirmationText="{{ data_get($preview, 'fqdn') . '/' }}"
                                confirmationLabel="Enter the preview deployment name to confirm deletion"
                                :shortConfirmationLabel="__('application.preview_deployment_name')" :confirmWithPassword="false">
                                <x-slot:trigger>
                                    <button id="preview-delete-trigger-{{ data_get($preview, 'pull_request_id') }}"
                                        type="button"></button>
                                </x-slot:trigger>
                            </x-modal-confirmation>
                        @endcan
                    </div>
                </div>

                <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                    <livewire:project.application.preview-domains
                        wire:key="preview-domains-{{ $preview->id }}"
                        :preview="$preview" />

                    @if ($application->build_pack === 'dockerimage')
                        <form wire:submit="save_preview({{ (int) $preview->id }})"
                            class="application-settings-section-body is-flush mt-3 overflow-visible">
                            <div class="data-table-header grid-cols-1"><span>{{ __('application.docker_tag') }}</span></div>
                            <div class="p-3">
                                <x-forms.input id="previewDockerTags.{{ $preview->id }}" canGate="update"
                                    :canResource="$application"
                                    wire:change="save_preview({{ (int) $preview->id }})" />
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        @empty
            <x-empty :title="__('application.no_preview_deployments')"
                :description="__('application.configure_a_pull_request_or_manual')"
                icon-name="eye" />
        @endforelse
    </x-application.settings-section>

</div>
