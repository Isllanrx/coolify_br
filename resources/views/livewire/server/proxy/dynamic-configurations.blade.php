<div>
    <x-slot:title>
        {{ __('server.proxy_dynamic_configuration') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="proxy" activeSubMenu="dynamic-confs" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            @if ($server->isFunctional())
                <div class="flex flex-wrap items-center justify-end gap-3 px-1">
                    <div class="flex items-center gap-2">
                        <x-forms.button wire:click="loadDynamicConfigurations">
                            <x-reicon name="refresh" class="size-3.5" />
                            {{ __('common.reload') }}
                        </x-forms.button>
                        @can('update', $server)
                            <x-modal-input :buttonTitle="__('common.add')" :title="__('server.new_dynamic_configuration')">
                                <livewire:server.proxy.new-dynamic-configuration :server_id="$server->id" />
                            </x-modal-input>
                        @endcan
                    </div>
                </div>

                <div x-init="$wire.initLoadDynamicConfigurations" class="contents">
                    <x-skeleton.settings-sections wire:loading.flex wire:target="initLoadDynamicConfigurations"
                        :label="__('server.loading_dynamic_configurations')" />
                    {{-- Add and delete reload the list through an event, which Livewire sends as __dispatch. --}}
                    <x-loading wire:loading.flex wire:target="loadDynamicConfigurations, __dispatch" compact
                        text="Reloading dynamic configurations..." class="justify-start! px-1" />

                    @if ($contents?->isNotEmpty())
                        @foreach ($contents as $fileName => $value)
                            @php
                                $displayName = str_replace('|', '.', $fileName);
                                $isManagedConfiguration = in_array($displayName, [
                                    'coolify.yaml',
                                    'Caddyfile',
                                    'coolify.caddy',
                                    'default_redirect_503.yaml',
                                    'default_redirect_503.caddy',
                                ]);
                            @endphp
                            <x-application.settings-section :title="$displayName"
                                wire:key="proxy-dynamic-configuration-{{ $fileName }}">
                                <x-slot:actions>
                                    @if ($isManagedConfiguration)
                                        <x-status-badge :status="__('common.managed')" type="neutral" />
                                    @else
                                        <livewire:server.proxy.dynamic-configuration-navbar
                                            :server_id="$server->id" :server="$server" :fileName="$fileName"
                                            :value="$value ?? ''" :newFile="false"
                                            wire:key="proxy-navbar-{{ $fileName }}" />
                                    @endif
                                </x-slot:actions>
                                @can('update', $server)
                                    <x-forms.textarea disabled wire:model="contents.{{ $fileName }}"
                                        rows="8" />
                                @else
                                    <p class="text-xs text-neutral-500 dark:text-fg-dim">
                                        {{ __('server.you_do_not_have_permission_to_view') }}
                                    </p>
                                @endcan
                            </x-application.settings-section>
                        @endforeach
                    @else
                        <x-application.settings-section wire:loading.remove :title="__('server.dynamic_configurations_2')">
                            <x-empty size="sm" :title="__('server.no_dynamic_configurations')"
                                :description="__('server.add_a_configuration_file_to_extend')"
                                icon-name="file-content" />
                        </x-application.settings-section>
                    @endif
                </div>
            @else
                <x-application.settings-section :title="__('server.dynamic_configurations_2')"
                    :helper="__('server.manage_additional_runtime_proxy_configuration')">
                    <x-empty size="sm" :title="__('server.server_validation_required')"
                        :description="__('server.validate_this_server_before_loading_proxy')"
                        icon-name="file-content" />
                </x-application.settings-section>
            @endif
        </div>
    </div>
</div>
