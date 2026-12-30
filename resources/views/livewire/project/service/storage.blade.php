@php
    $hasVolumes = $this->volumeCount > 0;
    $hasFiles = $this->fileCount > 0;
    $hasDirectories = $this->directoryCount > 0;
    $tabButtonBase = 'h-7 rounded-md px-2.5 text-[12px] font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-40';
    $tabButtonActive = 'bg-white text-black shadow-sm ring-1 ring-neutral-200 dark:bg-white/[0.09] dark:text-fg dark:ring-white/[0.08]';
    $tabButtonInactive = 'text-neutral-500 hover:text-black dark:text-fg-faint dark:hover:text-fg';
@endphp

<div class="flex flex-col gap-6">
    @if (
        $resource->getMorphClass() == 'App\Models\Application' ||
            $resource->getMorphClass() == 'App\Models\StandalonePostgresql' ||
            $resource->getMorphClass() == 'App\Models\StandaloneRedis' ||
            $resource->getMorphClass() == 'App\Models\StandaloneMariadb' ||
            $resource->getMorphClass() == 'App\Models\StandaloneKeydb' ||
            $resource->getMorphClass() == 'App\Models\StandaloneDragonfly' ||
            $resource->getMorphClass() == 'App\Models\StandaloneClickhouse' ||
            $resource->getMorphClass() == 'App\Models\StandaloneMongodb' ||
            $resource->getMorphClass() == 'App\Models\StandaloneMysql' ||
            $resource->getMorphClass() == 'App\Models\StandaloneSqlite')
        <x-application.settings-section id="storage-mounts-section" :title="__('service.persistent_storage')" :flush="true"
            :helper="$resource instanceof \App\Models\Application && $resource->git_based()
                ? __('service.preview_deployment_volumes_can_use_a')
                : __('service.mount_volumes_files_or_directories_to')">
            <x-slot:actions>
                @if ($resource?->build_pack !== 'dockercompose')
                    @can('update', $resource)
                        <div x-data="{
                            dropdownOpen: false,
                            volumeModalOpen: false,
                            fileModalOpen: false,
                            hostFileModalOpen: false,
                            directoryModalOpen: false
                        }"
                            @close-storage-modal.window="
                            if ($event.detail === 'volume') volumeModalOpen = false;
                            if ($event.detail === 'file') fileModalOpen = false;
                            if ($event.detail === 'host-file') hostFileModalOpen = false;
                            if ($event.detail === 'directory') directoryModalOpen = false;
                        ">
                            <div class="relative" @click.outside="dropdownOpen = false">
                                <x-forms.button
                                    class="button-highlighted"
                                    @click="dropdownOpen = !dropdownOpen" aria-haspopup="menu"
                                    x-bind:aria-expanded="dropdownOpen">
                                    <x-reicon name="plus" class="size-3.5" />
                                    {{ __('service.add_mount') }}
                                    <x-reicon name="chevron-down" class="size-3 opacity-55" />
                                </x-forms.button>

                                <div x-show="dropdownOpen" x-cloak role="menu"
                                    x-transition.origin.top.left
                                    class="listbox-panel left-0! right-auto! z-[90]! w-52! min-w-52! sm:left-auto! sm:right-0!">
                                    <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                        @click="volumeModalOpen = true; dropdownOpen = false">
                                        <x-reicon name="storages" class="size-3.5 shrink-0 opacity-70" />
                                        {{ __('service.volume_mount') }}
                                    </button>
                                    <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                        @click="fileModalOpen = true; dropdownOpen = false">
                                        <x-reicon name="file" class="size-3.5 shrink-0 opacity-70" />
                                        {{ __('service.file_mount') }}
                                    </button>
                                    <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                        @click="hostFileModalOpen = true; dropdownOpen = false">
                                        <x-reicon name="file-content" class="size-3.5 shrink-0 opacity-70" />
                                        {{ __('service.host_file_mount') }}
                                    </button>
                                    <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                        @click="directoryModalOpen = true; dropdownOpen = false">
                                        <x-reicon name="folder" class="size-3.5 shrink-0 opacity-70" />
                                        {{ __('service.directory_mount') }}
                                    </button>
                                </div>
                            </div>

                            {{-- Volume Modal --}}
                            <template x-teleport="body">
                                <div x-show="volumeModalOpen" @keydown.window.escape="volumeModalOpen=false"
                                    class="fixed top-0 left-0 lg:px-0 px-4 z-99 flex items-center justify-center w-screen h-screen">
                                    <div x-show="volumeModalOpen" x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                        x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0" @click="volumeModalOpen=false"
                                        class="absolute inset-0 w-full h-full bg-black/20 backdrop-blur-xs"></div>
                                    <div x-show="volumeModalOpen" x-trap.inert.noscroll="volumeModalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-add-volume-mount-title"
                                        x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave="ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                                        class="application-settings-form application-settings-section relative w-full min-w-full lg:min-w-[36rem] lg:max-w-2xl">
                                        <header>
                                            <h3 id="{{ $this->getId() }}-add-volume-mount-title">{{ __('service.add_volume_mount') }}</h3>
                                            <button @click="volumeModalOpen=false"
                                                class="flex size-7 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.07] dark:hover:text-fg">
                                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </header>
                                        <div class="application-settings-section-body relative flex items-center justify-center w-auto"
                                            x-init="$watch('volumeModalOpen', value => {
                                                if (value) {
                                                    $nextTick(() => {
                                                        const input = $el.querySelector('input');
                                                        input?.focus();
                                                    })
                                                }
                                            })">
                                            @if ($this->volumeUnavailableReason)
                                                <x-callout type="warning" :title="__('service.volume_mounts_are_unavailable')" class="w-full">
                                                    {{ $this->volumeUnavailableReason }}
                                                </x-callout>
                                            @else
                                            <form class="flex w-full flex-col gap-4"
                                                wire:submit='submitPersistentVolume'>
                                                <p class="text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                                    Mount a Docker volume inside the container. Coolify adds the
                                                    prefix <code class="break-all">{{ $resource->uuid }}-</code> to the
                                                    name, so that the volume name is unique on the server.
                                                </p>
                                                <div class="flex flex-col gap-4">
                                                    <x-forms.input canGate="update" :canResource="$resource" placeholder="pv-name"
                                                        id="name" :label="__('common.name')" required :helper="__('service.volume_name')" />
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/tmp/root" id="mount_path" :label="__('common.destination_path')"
                                                        required :helper="__('service.directory_inside_the_container')" />
                                                    <div class="flex justify-end pt-2">
                                                        <x-forms.button canGate="update" :canResource="$resource" type="submit">
                                                            {{ __('service.add_volume') }}
                                                        </x-forms.button>
                                                    </div>
                                                </div>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- File Modal --}}
                            <template x-teleport="body">
                                <div x-show="fileModalOpen" @keydown.window.escape="fileModalOpen=false"
                                    class="fixed top-0 left-0 lg:px-0 px-4 z-99 flex items-center justify-center w-screen h-screen">
                                    <div x-show="fileModalOpen" x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                        x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0" @click="fileModalOpen=false"
                                        class="absolute inset-0 w-full h-full bg-black/20 backdrop-blur-xs"></div>
                                    <div x-show="fileModalOpen" x-trap.inert.noscroll="fileModalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-add-file-mount-title"
                                        x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave="ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                                        class="application-settings-form application-settings-section relative w-full min-w-full lg:min-w-[36rem] lg:max-w-2xl">
                                        <header>
                                            <h3 id="{{ $this->getId() }}-add-file-mount-title">{{ __('service.add_file_mount') }}</h3>
                                            <button @click="fileModalOpen=false"
                                                class="flex size-7 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.07] dark:hover:text-fg">
                                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </header>
                                        <div class="application-settings-section-body relative flex items-center justify-center w-auto"
                                            x-init="$watch('fileModalOpen', value => {
                                                if (value) {
                                                    $nextTick(() => {
                                                        const input = $el.querySelector('input');
                                                        input?.focus();
                                                    })
                                                }
                                            })">
                                            <form class="flex w-full flex-col gap-4"
                                                x-data="{
                                                    hostPath: @js($this->fileStorageHostPath()),
                                                    filePath: @entangle('file_storage_path'),
                                                    sourcePath: @entangle('file_storage_source'),
                                                    previewPath() {
                                                        const source = (this.sourcePath || '').trim();
                                                        if (source !== '') {
                                                            return source.startsWith('/') ? source : `${this.hostPath}/${source.replace(/^\.\//, '')}`;
                                                        }
                                                        const path = (this.filePath || '').trim();

                                                        return this.hostPath + (path === '' ? '/' : (path.startsWith('/') ? path : `/${path}`));
                                                    },
                                                }"
                                                wire:submit='submitFileStorage'>
                                                <p class="text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                                    {{ __('service.create_a_managed_file_on_the') }}
                                                </p>
                                                <div class="flex flex-col gap-4">
                                                    <div class="rounded-lg bg-neutral-100 p-3 text-xs ring-1 ring-neutral-200 dark:bg-white/[0.04] dark:ring-white/[0.07]">
                                                        <div class="mb-1 font-medium">{{ __('service.host_file_path_2') }}</div>
                                                        <code class="break-all" x-text="previewPath()">{{ $this->fileStoragePreviewPath() }}</code>
                                                    </div>
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/etc/nginx/nginx.conf" id="file_storage_path"
                                                        :label="__('common.destination_path')" required
                                                        x-on:input="filePath = $event.target.value"
                                                        :helper="__('service.file_location_inside_the_container')" />
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/srv/config/app.conf" id="file_storage_source"
                                                        :label="__('common.source_path')"
                                                        x-on:input="sourcePath = $event.target.value"
                                                        :helper="__('service.optional_file_location_on_the_host')" />
                                                    <x-forms.textarea canGate="update" :canResource="$resource" :label="__('common.content')"
                                                        id="file_storage_content"></x-forms.textarea>
                                                    <div class="flex justify-end pt-2">
                                                        <x-forms.button canGate="update" :canResource="$resource" type="submit">
                                                            {{ __('service.add_file') }}
                                                        </x-forms.button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Host File Modal --}}
                            <template x-teleport="body">
                                <div x-show="hostFileModalOpen" @keydown.window.escape="hostFileModalOpen=false"
                                    class="fixed top-0 left-0 lg:px-0 px-4 z-99 flex items-center justify-center w-screen h-screen">
                                    <div x-show="hostFileModalOpen" x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                        x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0" @click="hostFileModalOpen=false"
                                        class="absolute inset-0 w-full h-full bg-black/20 backdrop-blur-xs"></div>
                                    <div x-show="hostFileModalOpen" x-trap.inert.noscroll="hostFileModalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-add-host-file-mount-title"
                                        x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave="ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                                        class="application-settings-form application-settings-section relative w-full min-w-full lg:min-w-[36rem] lg:max-w-2xl">
                                        <header>
                                            <h3 id="{{ $this->getId() }}-add-host-file-mount-title">{{ __('service.add_host_file_mount') }}</h3>
                                            <button @click="hostFileModalOpen=false"
                                                class="flex size-7 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.07] dark:hover:text-fg">
                                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </header>
                                        <div class="application-settings-section-body relative flex items-center justify-center w-auto"
                                            x-init="$watch('hostFileModalOpen', value => {
                                                if (value) {
                                                    $nextTick(() => {
                                                        const input = $el.querySelector('input');
                                                        input?.focus();
                                                    })
                                                }
                                            })">
                                            <form class="flex w-full flex-col gap-4"
                                                wire:submit='submitHostFileStorage'>
                                                <p class="text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                                    {{ __('service.bind_an_existing_host_file_into') }}
                                                </p>
                                                <div class="flex flex-col gap-4">
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/etc/nginx/nginx.conf"
                                                        id="host_file_storage_source" :label="__('service.host_file_path')" required
                                                        :helper="__('service.existing_file_on_the_host_system')" />
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/etc/nginx/nginx.conf"
                                                        id="host_file_storage_destination" :label="__('common.destination_path')"
                                                        required :helper="__('service.file_location_inside_the_container_2')" />
                                                    <div class="flex justify-end pt-2">
                                                        <x-forms.button canGate="update" :canResource="$resource" type="submit">
                                                            {{ __('service.add_host_file') }}
                                                        </x-forms.button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Directory Modal --}}
                            <template x-teleport="body">
                                <div x-show="directoryModalOpen" @keydown.window.escape="directoryModalOpen=false"
                                    class="fixed top-0 left-0 lg:px-0 px-4 z-99 flex items-center justify-center w-screen h-screen">
                                    <div x-show="directoryModalOpen" x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                        x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0" @click="directoryModalOpen=false"
                                        class="absolute inset-0 w-full h-full bg-black/20 backdrop-blur-xs"></div>
                                    <div x-show="directoryModalOpen" x-trap.inert.noscroll="directoryModalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-add-directory-mount-title"
                                        x-transition:enter="ease-out duration-100"
                                        x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave="ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                                        x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                                        class="application-settings-form application-settings-section relative w-full min-w-full lg:min-w-[36rem] lg:max-w-2xl">
                                        <header>
                                            <h3 id="{{ $this->getId() }}-add-directory-mount-title">{{ __('service.add_directory_mount') }}</h3>
                                            <button @click="directoryModalOpen=false"
                                                class="flex size-7 items-center justify-center rounded-md text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.07] dark:hover:text-fg">
                                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </header>
                                        <div class="application-settings-section-body relative flex items-center justify-center w-auto"
                                            x-init="$watch('directoryModalOpen', value => {
                                                if (value) {
                                                    $nextTick(() => {
                                                        const input = $el.querySelector('input');
                                                        input?.focus();
                                                    })
                                                }
                                            })">
                                            <form class="flex w-full flex-col gap-4"
                                                wire:submit='submitFileStorageDirectory'>
                                                <p class="text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                                    {{ __('service.bind_a_directory_from_the_host') }}
                                                </p>
                                                <div class="flex flex-col gap-4">
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="{{ application_configuration_dir() }}/{{ $resource->uuid }}/etc/nginx"
                                                        id="file_storage_directory_source" :label="__('service.source_directory')"
                                                        required :helper="__('service.directory_on_the_host_an_absolute')" />
                                                    <x-forms.input canGate="update" :canResource="$resource"
                                                        placeholder="/etc/nginx" id="file_storage_directory_destination"
                                                        :label="__('service.destination_directory')" required
                                                        :helper="__('service.directory_inside_the_container')" />
                                                    <div class="flex justify-end pt-2">
                                                        <x-forms.button canGate="update" :canResource="$resource" type="submit">
                                                            {{ __('service.add_directory') }}
                                                        </x-forms.button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    @endcan
                @endif
                @if ($hasVolumes || $hasFiles || $hasDirectories)
                    <div
                        class="inline-flex items-center gap-0.5 rounded-lg bg-neutral-100 p-1 dark:bg-white/[0.04]">
                        <button type="button" wire:click="setActiveTab('volumes')"
                            @disabled(!$hasVolumes)
                            @class([$tabButtonBase, $activeTab === 'volumes' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.volumes_count', ['count' => $this->volumeCount]) }}
                        </button>
                        <button type="button" wire:click="setActiveTab('files')"
                            @disabled(!$hasFiles)
                            @class([$tabButtonBase, $activeTab === 'files' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.files_count', ['count' => $this->fileCount]) }}
                        </button>
                        <button type="button" wire:click="setActiveTab('directories')"
                            @disabled(!$hasDirectories)
                            @class([$tabButtonBase, $activeTab === 'directories' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.directories_count', ['count' => $this->directoryCount]) }}
                        </button>
                    </div>
                @endif
            </x-slot:actions>

        @if (!$hasVolumes && !$hasFiles && !$hasDirectories)
            <x-empty size="sm" :title="__('service.no_persistent_storage')"
                :description="__('service.add_a_volume_file_or_directory')"
                icon-name="storages" />
        @elseif ($activeTab === 'volumes')
            @if ($hasVolumes)
                <livewire:project.shared.storages.all wire:key="volumes-{{ $resource->id }}"
                    :resource="$resource" />
            @else
                <x-empty size="sm" :title="__('service.no_volumes_configured')"
                    :description="__('service.switch_tabs_or_add_a_volume')" icon-name="storages" />
            @endif
        @elseif ($activeTab === 'files')
            <div class="flex flex-col gap-4 p-4">
                @if ($hasFiles)
                    @foreach ($this->files as $fs)
                        <livewire:project.service.file-storage :fileStorage="$fs"
                            wire:key="file-{{ $fs->id }}" />
                    @endforeach
                @else
                    <x-empty size="sm" :title="__('service.no_file_mounts_configured')"
                        :description="__('service.switch_tabs_or_add_a_file')" icon-name="file" />
                @endif
            </div>
        @else
            <div class="flex flex-col gap-4 p-4">
                @if ($hasDirectories)
                    @foreach ($this->directories as $fs)
                        <livewire:project.service.file-storage :fileStorage="$fs"
                            wire:key="directory-{{ $fs->id }}" />
                    @endforeach
                @else
                    <x-empty size="sm" :title="__('service.no_directory_mounts_configured')"
                        :description="__('service.switch_tabs_or_add_a_directory')" icon-name="folder" />
                @endif
            </div>
        @endif
        </x-application.settings-section>
    @else
        {{-- Service stack resources: one settings card + table per service --}}
        <x-application.settings-section :id="'storage-service-'.$resource->uuid"
            :title="Str::headline($resource->name)" :flush="true"
            :helper="__('service.volume_mounts_for_this_compose_service')">
            <x-slot:actions>
                @if ($hasVolumes || $hasFiles || $hasDirectories)
                    <div
                        class="inline-flex items-center gap-0.5 rounded-lg bg-neutral-100 p-1 dark:bg-white/[0.04]">
                        <button type="button" wire:click="setActiveTab('volumes')"
                            @disabled(!$hasVolumes)
                            @class([$tabButtonBase, $activeTab === 'volumes' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.volumes_count', ['count' => $this->volumeCount]) }}
                        </button>
                        <button type="button" wire:click="setActiveTab('files')"
                            @disabled(!$hasFiles)
                            @class([$tabButtonBase, $activeTab === 'files' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.files_count', ['count' => $this->fileCount]) }}
                        </button>
                        <button type="button" wire:click="setActiveTab('directories')"
                            @disabled(!$hasDirectories)
                            @class([$tabButtonBase, $activeTab === 'directories' ? $tabButtonActive : $tabButtonInactive])>
                            {{ __('service.directories_count', ['count' => $this->directoryCount]) }}
                        </button>
                    </div>
                @endif
            </x-slot:actions>

            @if (!$hasVolumes && !$hasFiles && !$hasDirectories)
                <x-empty size="sm" :title="__('service.no_storage_found')"
                    :description="__('service.no_volumes_files_or_directories_are')"
                    icon-name="storages" />
            @elseif ($activeTab === 'volumes')
                @if ($hasVolumes)
                    <livewire:project.shared.storages.all
                        wire:key="svc-volumes-{{ $resource->id }}"
                        :resource="$resource" />
                @else
                    <x-empty size="sm" :title="__('service.no_volumes_configured')"
                        :description="__('service.this_service_has_no_volume_mounts')" icon-name="storages" />
                @endif
            @elseif ($activeTab === 'files')
                <div class="flex flex-col gap-4 p-4">
                    @if ($hasFiles)
                        @foreach ($this->files as $fs)
                            <livewire:project.service.file-storage :fileStorage="$fs"
                                wire:key="file-{{ $fs->id }}" />
                        @endforeach
                    @else
                        <x-empty size="sm" :title="__('service.no_file_mounts_configured')"
                            :description="__('service.this_service_has_no_file_mounts')" icon-name="file" />
                    @endif
                </div>
            @else
                <div class="flex flex-col gap-4 p-4">
                    @if ($hasDirectories)
                        @foreach ($this->directories as $fs)
                            <livewire:project.service.file-storage :fileStorage="$fs"
                                wire:key="directory-{{ $fs->id }}" />
                        @endforeach
                    @else
                        <x-empty size="sm" :title="__('service.no_directory_mounts_configured')"
                            :description="__('service.this_service_has_no_directory_mounts')" icon-name="folder" />
                    @endif
                </div>
            @endif
        </x-application.settings-section>
    @endif

    @if (count($externalVolumes) > 0)
        {{-- External Compose volumes: read-only, no storage entry, never removed by Coolify --}}
        <x-application.settings-section :id="'external-volumes-'.$resource->uuid" :title="__('service.external_volumes')"
            :flush="true"
            :helper="__('service.docker_volumes_that_the_docker_compose')">
            <div class="flex w-full flex-col">
                <div
                    class="border-b border-neutral-200 px-4 py-3 text-[13px] leading-5 text-neutral-500 dark:border-white/[0.08] dark:text-fg-dim">
                    {{ __('service.managed_outside_coolify_coolify_never_removes') }}
                </div>
                <div class="data-table w-full">
                    <div class="data-table-header external-volumes-table-grid">
                        <span>{{ __('common.volume') }}</span>
                        <span>{{ __('service.docker_volume') }}</span>
                        <span>{{ __('common.mount_path') }}</span>
                        <span>{{ __('common.service') }}</span>
                    </div>
                    @foreach ($externalVolumes as $externalVolume)
                        <div class="env-table-item"
                            wire:key="external-volume-{{ $externalVolume['service'] }}-{{ $externalVolume['key'] }}">
                            <div
                                class="data-table-row external-volumes-table-grid text-[13px] text-neutral-700 dark:text-fg-dim">
                                <div class="min-w-0">
                                    <span class="volumes-mobile-label volumes-field-label">{{ __('common.volume') }}</span>
                                    <span class="block min-w-0 truncate font-medium text-neutral-950 dark:text-fg"
                                        title="{{ $externalVolume['key'] }}">{{ $externalVolume['key'] }}</span>
                                    <span class="block text-xs text-neutral-500 dark:text-fg-dim">{{ __('service.external_volume') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="volumes-mobile-label volumes-field-label">{{ __('service.docker_volume') }}</span>
                                    <span class="block min-w-0 truncate text-neutral-950 dark:text-fg"
                                        title="{{ $externalVolume['dockerName'] }}">{{ $externalVolume['dockerName'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="volumes-mobile-label volumes-field-label">{{ __('common.mount_path') }}</span>
                                    @foreach ($externalVolume['mountPaths'] as $mountPath)
                                        <span class="block min-w-0 truncate text-neutral-950 dark:text-fg"
                                            title="{{ $mountPath }}">{{ $mountPath }}</span>
                                    @endforeach
                                </div>
                                <div class="min-w-0">
                                    <span class="volumes-mobile-label volumes-field-label">{{ __('common.service') }}</span>
                                    <span class="block min-w-0 truncate"
                                        title="{{ $externalVolume['service'] }}">{{ $externalVolume['service'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-application.settings-section>
    @endif
</div>
