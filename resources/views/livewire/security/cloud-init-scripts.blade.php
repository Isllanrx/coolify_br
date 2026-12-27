<div>
    <x-slot:title>
        {{ __('security.cloud_init_scripts') }} | Coolify
    </x-slot>

    <x-security.settings-layout>
        <x-application.settings-section :title="__('security.cloud_init_scripts_2')"
            :description="__('security.reusable_initialization_scripts_for_cloud_servers')" flush>
        <x-slot:actions>
            @can('create', App\Models\CloudInitScript::class)
                <x-modal-input :title="__('security.new_cloud_init_script')">
                    <x-slot:content>
                        <button type="button"
                            class="button button-highlighted">
                            <x-reicon name="plus" class="size-3.5" />
                            {{ __('security.new_script') }}
                        </button>
                    </x-slot:content>
                    <livewire:security.cloud-init-script-form />
                </x-modal-input>
            @endcan
        </x-slot:actions>


            @if ($scripts->isEmpty())
                <x-empty :title="__('security.no_cloud_init_scripts')"
                    :description="__('security.create_a_script_to_reuse_it')"
                    icon-name="file-content" size="sm" />
            @else
                <div>
                    <div class="grid grid-cols-[minmax(0,1fr)_12rem_4.5rem] items-center gap-3 border-b border-neutral-200 bg-neutral-50 px-4 py-2.5 text-[13px] font-medium text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.05] dark:text-fg-faint">
                        <div class="pl-11">{{ __('security.script') }}</div>
                        <div>{{ __('security.last_updated') }}</div>
                        <div class="text-right">{{ __('common.actions') }}</div>
                    </div>
                    @foreach ($scripts as $script)
                        @can('view', $script)
                            <x-modal-input :title="__('security.edit_cloud_init_script')" isFullWidth :wireIgnore="false" :contentClicks="false"
                                wire:key="cloud-init-script-{{ $script->id }}"
                                class="border-b border-neutral-200 last:border-b-0 dark:border-white/[0.07]">
                                <x-slot:content>
                            <div
                                class="grid min-h-14 w-full grid-cols-[minmax(0,1fr)_12rem_4.5rem] items-center gap-3 px-4 py-2.5 text-left transition-colors hover:bg-neutral-50 dark:hover:bg-white/[0.025]"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-fg-dim">
                                        <x-reicon name="file-content" class="size-4" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3
                                            class="truncate text-[13px]! leading-4! font-semibold! text-black dark:text-fg">
                                            {{ $script->name }}
                                        </h3>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-[10px] text-neutral-400 dark:text-fg-faint">
                                        {{ __('security.updated_time', ['time' => $script->updated_at->diffForHumans()]) }}
                                    </span>
                                </div>
                                <div class="flex justify-end">
                                    <button type="button" class="icon-button" title="{{ __('security.edit_cloud_init_script_2') }}"
                                        aria-label="{{ __('security.edit_name', ['name' => $script->name]) }}" @click="modalOpen=true">
                                        <x-reicon name="settings" class="size-3.5" />
                                    </button>
                                </div>
                            </div>
                                </x-slot:content>
                                <livewire:security.cloud-init-script.show :cloud_init_script_uuid="$script->uuid"
                                    :modalMode="true" :key="'cloud-init-editor-'.$script->uuid" />
                            </x-modal-input>
                        @endcan
                    @endforeach
                </div>
            @endif
        </x-application.settings-section>

    </x-security.settings-layout>
</div>
