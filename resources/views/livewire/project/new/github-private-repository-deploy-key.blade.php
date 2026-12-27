<div class="mt-8 flex w-full max-w-none flex-col gap-6 lg:mt-3">
    @if ($current_step === 'private_keys')
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.private_repository') }}</h2>
                    <p>{{ __('new_resource.choose_the_ssh_key_coolify_will') }}</p>
                </div>
            </div>
            <div class="application-settings-section-body p-0!">
                @forelse ($private_keys as $key)
                    <button type="button"
                        class="group flex w-full items-center gap-3 border-b border-neutral-200 px-4 py-3 text-left transition-colors last:border-b-0 hover:bg-neutral-50 dark:border-white/[0.06] dark:hover:bg-white/[0.025]"
                        wire:click="setPrivateKey('{{ $key->id }}')"
                        wire:loading.attr="disabled" wire:target="setPrivateKey('{{ $key->id }}')"
                        wire:key="{{ $key->id }}">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                            <x-reicon name="keys" class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-black dark:text-fg">{{ $key->name }}</div>
                            <p class="mt-0.5 truncate text-xs text-neutral-500 dark:text-fg-dim">
                                {{ $key->description ?: __('new_resource.ssh_deploy_key') }}
                            </p>
                        </div>
                    </button>
                @empty
                    <x-empty :title="__('common.no_private_keys')"
                        :description="__('new_resource.create_an_ssh_key_before_connecting')"
                        icon-name="keys">
                        <x-slot:contents>
                            <a class="button" href="{{ route('security.private-key.index') }}" {{ wireNavigate() }}>
                                {{ __('new_resource.create_private_key') }}
                            </a>
                        </x-slot:contents>
                    </x-empty>
                @endforelse
            </div>
        </section>
    @endif

    @if ($current_step === 'repository')
        <form wire:submit="submit">
            <section class="application-settings-section">
                <div class="application-settings-section-header">
                    <div>
                        <h2>{{ __('new_resource.repository_configuration') }}</h2>
                        <p>{{ __('new_resource.enter_the_repository_location_and_choose') }}</p>
                    </div>
                    @include('livewire.project.new.partials.build-submit-button')
                </div>
                <div class="application-settings-section-body space-y-5">
                    <x-forms.input id="repository_url" required :label="__('new_resource.repository_url')"
                        :placeholder="__('new_resource.git_github_com_owner_repository_git')" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-forms.input id="branch" required :label="__('common.branch')" />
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
                                <x-forms.input type="number" required id="port" :label="__('common.port')"
                                    :readonly="$is_static || $build_pack === 'static'" />
                            @endif
                            @if ($is_static)
                                <x-forms.input id="publish_directory" required :label="__('common.publish_directory')" />
                            @endif
                        @endunless
                    </div>

                    @unless ($this->usesConfigFile())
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
                    @endunless

                    @include('livewire.project.new.partials.smart-scan-summary')

                    @unless ($this->usesConfigFile())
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
                    @endunless
                </div>
            </section>
        </form>
    @endif
</div>
