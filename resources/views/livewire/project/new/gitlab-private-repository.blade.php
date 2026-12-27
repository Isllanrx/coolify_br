<div class="mt-8 flex w-full max-w-none flex-col gap-6 lg:mt-3">
    @if ($gitlab_apps->isEmpty())
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('common.gitlab_app') }}</h2>
                    <p>{{ __('new_resource.connect_a_gitlab_app_before_selecting') }}</p>
                </div>
            </div>
            <div class="application-settings-section-body">
                <x-empty :title="__('new_resource.no_gitlab_apps')"
                    :description="__('new_resource.create_an_app_to_grant_coolify')"
                    icon-name="sources">
                    <x-slot:contents>
                        <x-modal-input :buttonTitle="__('new_resource.add_gitlab_app')" :title="__('common.new_gitlab_app')" closeOutside="false">
                            <livewire:source.gitlab.create />
                        </x-modal-input>
                    </x-slot:contents>
                </x-empty>
            </div>
        </section>
    @elseif ($current_step === 'gitlab_apps')
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.choose_gitlab_app') }}</h2>
                    <p>{{ __('new_resource.select_the_installation_that_can_access') }}</p>
                </div>
                <x-modal-input :buttonTitle="__('new_resource.add_gitlab_app')" :title="__('common.new_gitlab_app')" closeOutside="false">
                    <livewire:source.gitlab.create />
                </x-modal-input>
            </div>
            <div class="application-settings-section-body p-0!">
                @foreach ($gitlab_apps as $glapp)
                    <button type="button"
                        class="group flex w-full items-center gap-3 border-b border-neutral-200 px-4 py-3 text-left transition-colors last:border-b-0 hover:bg-neutral-50 dark:border-white/[0.06] dark:hover:bg-white/[0.025]"
                        wire:click.prevent="loadRepositories({{ $glapp->id }})"
                        wire:loading.attr="disabled" wire:target="loadRepositories({{ $glapp->id }})"
                        wire:key="{{ $glapp->id }}">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                            <x-git-icon class="size-4" git="App\Models\GitlabApp" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-black dark:text-fg">
                                {{ data_get($glapp, 'name') }}
                            </div>
                            <p class="mt-0.5 truncate text-xs text-neutral-500 dark:text-fg-dim">
                                {{ data_get($glapp, 'html_url') }}
                            </p>
                        </div>
                        <x-loading wire:loading wire:target="loadRepositories({{ $glapp->id }})" />
                    </button>
                @endforeach
            </div>
        </section>
    @elseif ($current_step === 'repository')
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.choose_repository') }}</h2>
                    <p>{{ __('new_resource.search_repositories_available_through_the_selected_gitlab') }}</p>
                </div>
                @if ($gitlab_app_id)
                    <x-forms.button wire:click.prevent="loadRepositories({{ $gitlab_app_id }})">
                        {{ __('common.refresh') }}
                    </x-forms.button>
                @endif
            </div>
            <div class="application-settings-section-body">
                @if ($repositories->isNotEmpty())
                    <div class="flex items-end gap-2">
                        <x-forms.listbox id="selected_project_id" :label="__('common.repository')" searchable live
                            :placeholder="__('new_resource.select_a_repository')" :searchPlaceholder="__('new_resource.search_repositories')"
                            :options="$repositories->map(fn ($repository) => [
                                'value' => data_get($repository, 'id'),
                                'label' => data_get($repository, 'path_with_namespace'),
                            ])->values()->all()" />
                        <x-forms.button :showLoadingIndicator="false" wire:click.prevent="loadBranches"
                            wire:target="loadBranches,selected_project_id">
                            <x-loading-on-button wire:loading.delay
                                wire:target="loadBranches,selected_project_id" />
                            {{ __('new_resource.load_repository') }}
                        </x-forms.button>
                    </div>
                @else
                    <x-empty size="sm" :title="__('new_resource.no_repositories_available')"
                        :description="__('new_resource.review_this_gitlab_app_configuration_and')" />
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
                        <x-forms.button type="submit" isHighlighted>{{ __('common.continue') }}</x-forms.button>
                    </div>
                    <div class="application-settings-section-body space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-forms.listbox id="selected_branch_name" :label="__('common.branch')" required
                                :options="$branches->map(fn ($branch) => [
                                    'value' => data_get($branch, 'name'),
                                    'label' => data_get($branch, 'name'),
                                ])->values()->all()" />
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
                        </div>

                        @if ($build_pack === 'nixpacks')
                            <x-nixpacks-deprecated-callout />
                        @endif

                        @if ($build_pack === 'dockercompose')
                            <x-forms.repository-paths class="sm:grid-cols-2" base="base_directory"
                                file="docker_compose_location" fileLabel="Compose file" compose
                                defaultFile="/docker-compose.yaml" />
                        @else
                            <x-forms.input id="base_directory" :label="__('common.base_directory')" placeholder="/"
                                :helper="__('new_resource.repository_directory_used_as_the_build')" />
                        @endif
                    </div>
                </section>
            </form>
        @endif
    @endif
</div>
