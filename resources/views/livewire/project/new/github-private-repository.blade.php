<div class="mt-8 flex w-full max-w-none flex-col gap-6 lg:mt-3">
    @if ($github_apps->isEmpty())
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('common.github_app') }}</h2>
                    <p>{{ __('new_resource.connect_a_github_app_before_selecting') }}</p>
                </div>
            </div>
            <x-empty :title="__('new_resource.no_github_apps')"
                :description="__('new_resource.create_an_app_to_grant_coolify')"
                icon-name="sources">
                <x-slot:contents>
                    <x-modal-input :buttonTitle="__('new_resource.add_github_app')" :title="__('common.new_github_app')" closeOutside="false">
                        <livewire:source.github.create />
                    </x-modal-input>
                </x-slot:contents>
            </x-empty>
        </section>
    @elseif ($current_step === 'github_apps')
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.choose_github_app') }}</h2>
                    <p>{{ __('new_resource.select_the_installation_that_can_access') }}</p>
                </div>
                <x-modal-input :buttonTitle="__('new_resource.add_github_app')" :title="__('common.new_github_app')" closeOutside="false">
                    <livewire:source.github.create />
                </x-modal-input>
            </div>
            <div class="application-settings-section-body p-0!">
                @foreach ($github_apps as $ghapp)
                    <button type="button"
                        class="group relative flex w-full items-center gap-3 border-b border-neutral-200 px-4 py-3 text-left transition-colors last:border-b-0 hover:bg-neutral-50 dark:border-white/[0.06] dark:hover:bg-white/[0.025]"
                        wire:click.prevent="loadRepositories({{ $ghapp->id }})"
                        wire:loading.class="coolbox-loading"
                        wire:loading.attr="disabled" wire:target="loadRepositories({{ $ghapp->id }})"
                        wire:key="{{ $ghapp->id }}">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                            <x-reicon name="sources" class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-black dark:text-fg">
                                {{ data_get($ghapp, 'name') }}
                            </div>
                            <p class="mt-0.5 truncate text-xs text-neutral-500 dark:text-fg-dim">
                                {{ data_get($ghapp, 'html_url') }}{{ $ghapp->accountName() ? ' · '.$ghapp->accountName() : '' }}
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>
    @elseif ($current_step === 'repository')
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.choose_repository') }}</h2>
                    <p>{{ __('new_resource.search_repositories_available_through') }} {{ $github_app->name }}.</p>
                </div>
                <div class="flex items-center gap-2">
                    <x-forms.button wire:click.prevent="loadRepositories({{ $github_app->id }})">
                        {{ __('common.refresh') }}
                    </x-forms.button>
                    <a target="_blank" class="button" href="{{ getInstallationPath($github_app) }}">
                        {{ __('new_resource.github_access') }}
                        <x-reicon name="arrow-right" class="size-3.5 -rotate-45" />
                    </a>
                </div>
            </div>
            <div class="application-settings-section-body">
                @if ($repositories->isNotEmpty())
                    <div class="flex items-end gap-2">
                        <x-forms.listbox searchable id="selected_repository_id" :label="__('common.repository')" required live
                            :searchPlaceholder="__('new_resource.search_repositories')"
                            :options="$repositories->map(fn ($repository) => [
                                'value' => data_get($repository, 'id'),
                                'label' => data_get($repository, 'full_name', data_get($repository, 'name')),
                            ])->values()->all()" />
                        <x-forms.button :showLoadingIndicator="false" wire:click.prevent="loadBranches"
                            wire:loading.attr="disabled"
                            wire:target="loadBranches,selected_repository_id">
                            <x-loading-on-button wire:loading.delay
                                wire:target="loadBranches,selected_repository_id" />
                            {{ __('new_resource.load_repository') }}
                        </x-forms.button>
                    </div>
                @else
                    <x-empty size="sm" :title="__('new_resource.no_repositories_available')"
                        :description="__('new_resource.review_this_github_app_installation_and')" />
                @endif
            </div>
        </section>

        @if ($branches->isNotEmpty())
            <form wire:submit="submit">
                <section class="application-settings-section">
                    <div class="application-settings-section-header">
                        <div>
                            <h2>{{ __('new_resource.build_configuration') }}</h2>
                            <p>{{ __('new_resource.choose_the_branch_and_build_strategy') }}</p>
                        </div>
                        @include('livewire.project.new.partials.build-submit-button')
                    </div>
                    <div class="application-settings-section-body space-y-5">
                        @include('livewire.project.new.partials.smart-scan-summary')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-forms.listbox searchable id="selected_branch_name" :label="__('common.branch')" required
                                :searchPlaceholder="__('new_resource.search_branches')"
                                :options="$branches->map(fn ($branch) => [
                                    'value' => data_get($branch, 'name'),
                                    'label' => data_get($branch, 'name'),
                                ])->values()->all()" />
                            @unless ($this->usesConfigFile())
                                <x-forms.listbox id="build_pack" :label="__('new_resource.build_pack')" required live :options="[
                                    ['value' => 'railpack', 'label' => 'Railpack'],
                                    ['value' => 'nixpacks', 'label' => __('common.nixpacks_deprecated')],
                                    ['value' => 'static', 'label' => __('common.static')],
                                    ['value' => 'dockerfile', 'label' => 'Dockerfile'],
                                    ['value' => 'dockercompose', 'label' => 'Docker Compose'],
                                ]" />
                                @if ($show_is_static)
                                    <x-forms.listbox id="is_static" :label="__('new_resource.output_type')" onChange="instantSave"
                                        :options="[
                                            ['value' => false, 'label' => __('new_resource.web_application')],
                                            ['value' => true, 'label' => __('new_resource.static_site')],
                                        ]" />
                                    <x-forms.input type="number" id="port" :label="__('common.port')"
                                        :readonly="$is_static || $build_pack === 'static'"
                                        :helper="__('new_resource.port_the_application_listens_on')" />
                                @endif
                                @if ($is_static)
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
    @endif
</div>
