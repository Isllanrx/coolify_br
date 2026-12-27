<div x-data x-init="$nextTick(() => { if ($refs.autofocusInput) $refs.autofocusInput.focus(); })"
    class="mt-8 flex w-full max-w-none flex-col gap-6 lg:mt-3">
    <form wire:submit="loadBranch">
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.public_git_repository') }}</h2>
                    <p>{{ __('new_resource.connect_a_public_repository_over_https') }}</p>
                </div>
            </div>
            <div class="application-settings-section-body">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <x-forms.input required id="repository_url" :label="__('new_resource.repository_url')"
                            :helper="view('components.repository-url-helper')->render()" placeholder="https://github.com/owner/repository"
                            autofocus />
                    </div>
                    <x-forms.button type="submit" class="w-full justify-center sm:w-auto"
                        wire:loading.attr="disabled" wire:target="loadBranch" :showLoadingIndicator="false">
                        <svg wire:loading wire:target="loadBranch" class="size-3.5 shrink-0 animate-spin"
                            viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor"
                                stroke-width="3" />
                            <path class="opacity-75" d="M21 12a9 9 0 0 0-9-9" stroke="currentColor"
                                stroke-width="3" stroke-linecap="round" />
                        </svg>
                        {{ __('new_resource.check_repository') }}
                    </x-forms.button>
                </div>
                <p class="mt-2 text-xs text-neutral-500 dark:text-fg-dim">
                    {{ __('new_resource.need_a_sample_browse') }}
                    <a class="font-medium text-coollabs hover:underline dark:text-brand-light"
                        href="https://github.com/coollabsio/coolify-examples/" target="_blank">
                        {{ __('new_resource.coolify_examples') }}
                    </a>.
                </p>
            </div>
        </section>
    </form>

    @if ($branchFound)
        <form wire:submit="submit">
            <section class="application-settings-section">
                <div class="application-settings-section-header">
                    <div>
                        <h2>{{ __('new_resource.build_configuration') }}</h2>
                        <p>{{ __('new_resource.choose_how_coolify_builds_and_runs') }}</p>
                    </div>
                    @include('livewire.project.new.partials.build-submit-button')
                </div>
                <div class="application-settings-section-body space-y-5">
                    @if ($rate_limit_remaining && $rate_limit_reset)
                        <x-callout type="info" :title="__('new_resource.git_provider_rate_limit')">
                            {{ __('new_resource.count_requests_remain_the_limit_resets', ['count' => $rate_limit_remaining, 'time' => $rate_limit_reset]) }}
                        </x-callout>
                    @endif

                    @include('livewire.project.new.partials.smart-scan-summary')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-forms.input id="git_branch" :label="__('common.branch')"
                            :disabled="$git_source !== 'other'"
                            :helper="__('new_resource.you_can_choose_another_branch_after')" />
                        @unless ($this->usesConfigFile())
                            <x-forms.listbox id="build_pack" :label="__('new_resource.build_pack')" required live :options="[
                                ['value' => 'railpack', 'label' => 'Railpack'],
                                ['value' => 'nixpacks', 'label' => __('common.nixpacks_deprecated')],
                                ['value' => 'static', 'label' => __('common.static')],
                                ['value' => 'dockerfile', 'label' => 'Dockerfile'],
                                ['value' => 'dockercompose', 'label' => 'Docker Compose'],
                            ]" />
                            @if ($show_is_static)
                                <x-forms.listbox id="isStatic" :label="__('new_resource.output_type')" onChange="instantSave"
                                    :options="[
                                        ['value' => false, 'label' => __('new_resource.web_application')],
                                        ['value' => true, 'label' => __('new_resource.static_site')],
                                    ]" />
                                <x-forms.input type="number" id="port" :label="__('common.port')"
                                    :readonly="$isStatic || $build_pack === 'static'"
                                    :helper="__('new_resource.port_the_application_listens_on')" />
                            @endif
                            @if ($isStatic)
                                <x-forms.input id="publish_directory" :label="__('common.publish_directory')"
                                    :helper="__('new_resource.directory_containing_the_generated_static_assets')" />
                            @endif
                        @endunless
                    </div>

                    @unless ($this->usesConfigFile())
                        @if ($build_pack === 'nixpacks')
                            <x-nixpacks-deprecated-callout />
                        @endif

                        {{-- Dockerfile: pick a detected file or type a path --}}
                        @if ($build_pack === 'dockerfile')
                            <x-forms.listbox id="selectedDockerfile" :label="__('common.dockerfile')" live searchable allowCustom placeholder="/Dockerfile"
                                :emptyText="__('new_resource.no_dockerfiles_detected_type_a_path')"
                                :searchPlaceholder="__('new_resource.search_or_type_a_path')"
                                :helper="__('new_resource.select_a_detected_dockerfile_or_type')"
                                :options="collect($detectedDockerfiles)->map(fn ($file) => ['value' => $file, 'label' => $file])->all()" />
                        @endif

                        {{-- Docker Compose file selector: pick a detected file or type a path --}}
                        @if ($build_pack === 'dockercompose' && count($detectedDockerComposeFiles) > 0)
                            <x-forms.listbox id="selectedDockerComposeFile" :label="__('new_resource.docker_compose_file')" live searchable allowCustom
                                :searchPlaceholder="__('new_resource.search_or_type_a_path')"
                                :helper="__('new_resource.select_a_detected_docker_compose_file')"
                                :options="collect($detectedDockerComposeFiles)->map(fn ($file) => ['value' => $file, 'label' => $file])->all()" />
                        @endif

                        @if ($build_pack === 'dockercompose')
                            <x-forms.repository-paths class="sm:grid-cols-2" base="base_directory"
                                file="docker_compose_location" fileLabel="Compose file" compose
                                defaultFile="/docker-compose.yaml" />
                        @else
                            <x-forms.input id="base_directory" :label="__('common.base_directory')" placeholder="/"
                                :helper="__('new_resource.repository_directory_used_as_the_build')" />
                        @endif
                    @endunless
                </div>
            </section>
        </form>
    @endif
</div>
