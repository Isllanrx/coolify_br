<div>
    <x-slot:title>
        {{ __('security.keys_tokens') }} | Coolify
    </x-slot>

    <x-security.settings-layout>
        <x-application.settings-section :title="__('security.private_keys')"
            :description="__('security.ssh_keys_used_to_connect_servers')" flush>
        <x-slot:actions>
            @can('create', App\Models\PrivateKey::class)
                <x-modal-confirmation :title="__('security.confirm_unused_ssh_key_deletion')"
                    isErrorButton submitAction="cleanupUnusedKeys"
                    :actions="[__('security.all_unused_ssh_keys_marked_with')]"
                    :confirmWithText="false" :confirmWithPassword="false">
                    <x-slot:trigger>
                        <button type="button"
                            class="button button-error whitespace-nowrap">
                            <span class="max-sm:hidden">{{ __('security.delete_unused_keys') }}</span>
                            <span class="sm:hidden">{{ __('security.delete_unused') }}</span>
                        </button>
                    </x-slot:trigger>
                </x-modal-confirmation>

                <div x-data="{ dropdownOpen: false }" class="relative"
                    @click.outside="dropdownOpen = false" @keydown.escape.window="dropdownOpen = false">
                    <button type="button" @click="dropdownOpen = !dropdownOpen"
                        class="button whitespace-nowrap button-highlighted"
                        aria-haspopup="menu" :aria-expanded="dropdownOpen">
                        <x-reicon name="plus" class="size-3.5" />
                        <span class="max-sm:hidden">{{ __('common.new_private_key') }}</span>
                        <span class="sm:hidden">{{ __('common.new_key') }}</span>
                        <x-reicon name="chevron-down" class="size-3 opacity-55" />
                    </button>

                    <div x-cloak x-show="dropdownOpen" x-transition.origin.top.right role="menu"
                        class="listbox-panel left-auto! right-0! z-[90]! w-64! min-w-64!">
                        <button type="button" class="listbox-option justify-start! gap-2.5!"
                            wire:click="generatePrivateKey('ed25519')" @click="dropdownOpen = false"
                            role="menuitem">
                            <x-reicon name="keys" class="size-3.5 shrink-0 opacity-70" />
                            {{ __('common.generate_ed25519') }}
                        </button>
                        <button type="button" class="listbox-option justify-start! gap-2.5!"
                            wire:click="generatePrivateKey('rsa')" @click="dropdownOpen = false"
                            role="menuitem">
                            <x-reicon name="keys" class="size-3.5 shrink-0 opacity-70" />
                            {{ __('common.generate_rsa') }}
                        </button>
                        <button type="button" class="listbox-option justify-start! gap-2.5!"
                            wire:click="generatePrivateKey('mldsa44-ed25519')" @click="dropdownOpen = false"
                            role="menuitem">
                            <x-reicon name="keys" class="size-3.5 shrink-0 opacity-70" />
                            {{ __('common.generate_ml_dsa') }}
                            <span class="ml-auto text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.post_quantum') }}</span>
                        </button>
                        <x-modal-input :title="__('common.add_private_key_manually')">
                            <x-slot:content>
                                <button type="button" @click="dropdownOpen = false"
                                    class="listbox-option justify-start! gap-2.5!" role="menuitem">
                                    <x-reicon name="plus" class="size-3.5 shrink-0 opacity-70" />
                                    {{ __('common.add_manually') }}
                                </button>
                            </x-slot:content>
                            <livewire:security.private-key.create :modal_mode="true" />
                        </x-modal-input>
                    </div>
                </div>
            @endcan
        </x-slot:actions>


    @if ($privateKeys->isEmpty())
        <x-empty :title="__('security.no_private_keys_yet')"
            :description="__('security.generate_or_add_an_ssh_key')"
            icon-name="keys" />
    @else
        <div>
            <div class="grid grid-cols-[minmax(0,1fr)_7rem_4.5rem] items-center gap-3 border-b border-neutral-200 bg-neutral-50 px-4 py-2.5 text-[13px] font-medium text-neutral-500 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_7rem_4.5rem] dark:border-white/[0.08] dark:bg-white/[0.05] dark:text-fg-faint">
                <div class="pl-11">{{ __('common.private_key_2') }}</div>
                <div class="hidden sm:block">{{ __('common.description') }}</div>
                <div class="text-center">{{ __('common.status') }}</div>
                <div class="text-right">{{ __('common.actions') }}</div>
            </div>
            @foreach ($privateKeys as $key)
                @can('view', $key)
                    <div wire:key="private-key-{{ $key->id }}"
                        class="border-b border-neutral-200 last:border-b-0 dark:border-white/[0.07]">
                    <div
                        class="grid min-h-14 w-full grid-cols-[minmax(0,1fr)_7rem_4.5rem] items-center gap-3 px-4 py-2.5 text-left transition-colors hover:bg-neutral-50 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_7rem_4.5rem] dark:hover:bg-white/[0.025]"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-fg-dim">
                                <x-reicon name="keys" class="size-4" />
                            </div>
                            <div class="flex min-w-0 flex-1 items-center gap-2">
                                <h3 class="truncate text-[13px]! leading-4! font-semibold! text-black dark:text-fg">
                                    {{ data_get($key, 'name') }}
                                </h3>
                                @if ($key->isWeak())
                                    <button type="button" class="shrink-0"
                                        title="{{ $key->isOnlyGithubAppKey() ? 'Weak key. GitHub makes GitHub App keys only as RSA 2048 keys. This causes no problem at the moment: Coolify uses this key only to sign GitHub API tokens, not for SSH.' : 'Weak key. Open it and rotate it to a new Ed25519 key.' }}"
                                        @click="$dispatch('open-private-key-editor', { name: @js($key->name), description: @js($key->description ?? '') })"
                                        wire:click="openEditor('{{ $key->uuid }}')">
                                        <x-status-badge size="sm" :label="__('security.weak_key')" type="warning" />
                                    </button>
                                @endif
                            </div>
                        </div>
                        <p class="hidden truncate text-[12px] text-neutral-500 sm:block dark:text-fg-dim">
                            {{ $key->description ?: '-' }}
                        </p>
                        <div class="flex justify-center">
                            @if ($key->isInUse())
                                <x-status-badge :label="__('security.in_use')" type="success" />
                            @else
                                <x-status-badge :label="__('common.unused')" type="warning" />
                            @endif
                        </div>
                        <div class="flex justify-end">
                            <button type="button" class="icon-button" title="{{ __('security.edit_private_key_2') }}"
                                aria-label="{{ __('security.edit_name', ['name' => $key->name]) }}"
                                @click="$dispatch('open-private-key-editor', { name: @js($key->name), description: @js($key->description ?? '') })"
                                wire:click="openEditor('{{ $key->uuid }}')">
                                <x-reicon name="settings" class="size-3.5" />
                            </button>
                        </div>
                    </div>
                    </div>
                @else
                    <div class="grid min-h-14 cursor-not-allowed grid-cols-[minmax(0,1fr)_7rem_4.5rem] items-center gap-3 border-b border-neutral-200 px-4 py-2.5 opacity-65 last:border-b-0 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_7rem_4.5rem] dark:border-white/[0.07]"
                        title="{{ __('security.you_do_not_have_permission_to_view_this') }}">
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-400 dark:border-white/[0.08] dark:bg-white/[0.05] dark:text-fg-faint">
                                <x-reicon name="keys" class="size-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-[13px]! leading-4! font-semibold! text-black dark:text-fg">
                                    {{ data_get($key, 'name') }}
                                </h3>
                            </div>
                        </div>
                        <p class="hidden truncate text-[12px] text-neutral-500 sm:block dark:text-fg-dim">{{ $key->description ?: '-' }}</p>
                        <div class="flex flex-wrap justify-center gap-2">
                            <x-status-badge :label="__('security.view_only')" type="neutral" />
                            @if (!$key->isInUse())
                                <x-status-badge :label="__('common.unused')" type="warning" />
                            @endif
                        </div>
                        <span class="size-7"></span>
                    </div>
                @endcan
            @endforeach
        </div>
    @endif

    <x-modal-input :title="__('security.edit_private_key')" :wireIgnore="false" :contentClicks="false"
        @open-private-key-editor.window="modalOpen=true">
        <x-slot:content><span class="hidden" aria-hidden="true"></span></x-slot:content>
        {{-- Own state: the modal content is teleported, so $refs of the modal root cannot reach these fields. --}}
        <div wire:loading.flex wire:target="openEditor" aria-label="{{ __('security.loading_private_key_editor') }}"
            class="w-full flex-col gap-4" x-data="{ name: '', description: '' }"
            @open-private-key-editor.window="name = $event.detail.name; description = $event.detail.description">
            <div class="grid gap-4 lg:grid-cols-2">
                <x-forms.input :label="__('common.name')" required x-bind:value="name" />
                <x-forms.input :label="__('common.description')" x-bind:value="description" />
                <div class="lg:col-span-2">
                    <x-forms.input :label="__('common.public_key')" loading
                        :helper="__('security.copy_this_value_to_ssh_authorized')" />
                </div>
                <div class="lg:col-span-2">
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <label class="text-[13px] font-medium">{{ __('common.private_key_2') }} <span class="text-helper">*</span></label>
                        <span class="text-[11px] font-medium text-neutral-400 dark:text-fg-faint">{{ __('security.edit_key') }}</span>
                    </div>
                    <x-forms.input loading :allowToPeak="false" />
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                <x-forms.button disabled isError>{{ __('common.delete') }}</x-forms.button>
                <x-forms.button disabled isHighlighted>{{ __('common.save_changes_2') }}</x-forms.button>
            </div>
        </div>
        @if ($selectedPrivateKeyUuid)
            <div wire:loading.remove wire:target="openEditor">
                <livewire:security.private-key.show :private_key_uuid="$selectedPrivateKeyUuid"
                    :key="'private-key-editor-'.$selectedPrivateKeyUuid" />
            </div>
        @endif
    </x-modal-input>
        </x-application.settings-section>

    </x-security.settings-layout>
</div>
