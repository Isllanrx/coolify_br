<div class="mt-8">
    @php
        $secretManagerDescription = __('project.reference_remote_secrets_in_your_environment');
        $removeSourceWarning = __('project.existing_vault_reference_variables_will_fail');
    @endphp
    <x-application.settings-section :title="__('project.secret_manager')" :description="$secretManagerDescription">

        @if (! $link && $availableTokens->isEmpty())
            @can('viewAny', \App\Models\IntegrationToken::class)
                <x-empty :title="__('project.no_secret_manager_tokens')"
                    :description="__('project.add_a_doppler_infisical_or_hashicorp')"
                    icon-name="keys" size="sm">
                    <x-slot:actions>
                        <a class="button" href="{{ route('security.integration-tokens') }}" {{ wireNavigate() }}>
                            {{ __('common.integration_tokens') }}
                        </a>
                    </x-slot:actions>
                </x-empty>
            @else
                <x-empty :title="__('project.no_secret_manager_source')" :description="__('project.this_resource_does_not_use_a')"
                    icon-name="keys" size="sm" />
            @endcan
        @else
            @can('update', $resource)
                <div class="application-settings-form flex w-full flex-col gap-4">
                    <div class="flex items-end gap-2">
                        <x-forms.listbox id="integration_token_uuid" :label="__('project.integration_token')" :live="true"
                            :placeholder="__('project.select_a_secret_manager_token')" :options="$availableTokens
                                ->map(fn ($token) => [
                                    'value' => $token->uuid,
                                    'label' => $token->name.' ('.$token->providerName().')',
                                ])
                                ->all()" />
                        @if ($link)
                            <x-modal-confirmation :title="__('project.remove_secret_manager_source')" isErrorButton
                                :buttonTitle="__('common.remove')" submitAction="removeSource"
                                :actions="[$removeSourceWarning]"
                                :confirmWithText="false" :confirmWithPassword="false"
                                step1ButtonText="Remove source" />
                        @endif
                    </div>

                    @if ($link)
                        @if ($selectedToken?->provider === 'doppler')
                            @if ($selectedToken->dopplerTokenType() === 'service_account')
                                <div class="grid gap-4 lg:grid-cols-2">
                                    <x-forms.input required id="settings.project" :label="__('project.project_required')"
                                        canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                                    <x-forms.input required id="settings.config" :label="__('project.config_required')" placeholder="prd"
                                        canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                                </div>
                            @else
                                <p class="text-[12px] text-neutral-500 dark:text-fg-dim">
                                    {{ __('project.project_and_config_are_fixed_by') }}
                                </p>
                            @endif
                        @elseif ($selectedToken?->provider === 'infisical')
                            <div class="grid gap-4 lg:grid-cols-3">
                                <x-forms.input required id="settings.project_id" :label="__('project.project_id')"
                                    canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                                <x-forms.input required id="settings.environment" :label="__('project.environment_slug')"
                                    placeholder="prod" canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                                <x-forms.input id="settings.secret_path" :label="__('project.secret_path')" placeholder="/"
                                    canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                            </div>
                        @elseif ($selectedToken?->provider === 'vault')
                            <div class="grid gap-4 lg:grid-cols-2">
                                <x-forms.input required id="settings.mount" :label="__('project.kv_v2_mount')" placeholder="secret"
                                    canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                                <x-forms.input required id="settings.path" :label="__('project.secret_path')"
                                    placeholder="my-app/production" canGate="useTeamCredentials" :canResource="$resource" wire:blur="saveSettings" />
                            </div>
                        @endif

                        <div class="flex flex-col gap-3">
                            <div class="flex items-center gap-2">
                                <x-forms.button wire:click="loadKeys" wire:target="loadKeys">
                                    {{ $keysLoaded ? __('project.reload_keys') : __('project.browse_keys') }}
                                </x-forms.button>
                                @if ($keysLoaded)
                                    <x-forms.button wire:click="importAll" wire:target="importAll" isHighlighted>
                                        {{ __('project.import_all_keys') }}
                                    </x-forms.button>
                                @endif
                            </div>

                            @if ($keysLoaded)
                                @if (count($keys) === 0)
                                    <div class="text-[12px] text-neutral-500 dark:text-fg-dim">
                                        {{ __('project.no_secrets_found_at_this_source') }}
                                    </div>
                                @else
                                    <x-forms.input :label="__('project.search_keys')" :placeholder="__('project.filter_key_names')"
                                        wire:model.live.debounce.300ms="search" />
                                    <div class="divide-y divide-neutral-200 rounded-lg border border-neutral-200 dark:divide-white/[0.07] dark:border-white/[0.08]">
                                        @forelse ($filteredKeys as $key)
                                            <div wire:key="secret-key-{{ $key }}"
                                                class="flex items-center justify-between gap-3 px-3 py-2">
                                                <div class="flex min-w-0 flex-col">
                                                    <span class="font-mono text-[12px] text-black dark:text-fg">{{ $key }}</span>
                                                    <span class="font-mono text-[11px] text-neutral-400 dark:text-fg-dim">{{ '{{vault.'.$key.'}'.'}' }}</span>
                                                </div>
                                                @if (isset($invalidKeys[$key]))
                                                    <span class="shrink-0 text-[11px] text-neutral-500 dark:text-fg-dim">
                                                        {{ __('project.not_a_valid_variable_name') }}
                                                    </span>
                                                @else
                                                    <x-forms.button wire:click="addReference({{ \Illuminate\Support\Js::from($key) }})"
                                                        wire:target="addReference({{ \Illuminate\Support\Js::from($key) }})">
                                                        {{ __('project.add_as_variable') }}
                                                    </x-forms.button>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="px-3 py-2 text-[12px] text-neutral-500 dark:text-fg-dim">
                                                {{ __('project.no_keys_match_the_search') }}
                                            </div>
                                        @endforelse
                                    </div>
                                    <p class="text-[11px] text-neutral-500 dark:text-fg-dim">
                                        {!! __('project.key_names_only_values_stay_in', ['reference' => '<span class="font-mono">KEY={{vault.KEY}'.'}</span>']) !!}
                                    </p>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            @else
                @if ($link)
                    <div class="px-1 py-2 text-[13px] text-black dark:text-fg">
                        {{ $link->integrationToken->providerName() }}
                        <span class="text-neutral-500 dark:text-fg-dim">
                            {{ $link->integrationToken->name }} &middot; {{ $link->sourceSummary() }}
                        </span>
                    </div>
                @else
                    <x-empty :title="__('project.no_secret_manager_source')" :description="__('project.this_resource_does_not_use_a')"
                        icon-name="keys" size="sm" />
                @endif
            @endcan
        @endif

        @if ($otherSources->isNotEmpty())
            <div class="mt-6 flex flex-col gap-2">
                <div class="text-[13px] font-medium text-black dark:text-fg">{{ __('project.named_sources') }}</div>
                <div class="divide-y divide-neutral-200 rounded-lg border border-neutral-200 dark:divide-white/[0.07] dark:border-white/[0.08]">
                    @foreach ($otherSources as $source)
                        <div wire:key="secret-source-{{ $source->uuid }}"
                            class="flex flex-wrap items-center justify-between gap-3 px-3 py-2">
                            <div class="flex min-w-0 flex-col">
                                <span class="font-mono text-[12px] text-black dark:text-fg">{{ $source->sourceName() }}</span>
                                <span class="text-[12px] text-neutral-500 dark:text-fg-dim">
                                    {{ $source->integrationToken->providerName() }} &middot; {{ $source->integrationToken->name }}
                                </span>
                            </div>
                            <span class="font-mono text-[11px] text-neutral-400 dark:text-fg-dim">{{ $source->referenceFor('KEY') }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-neutral-500 dark:text-fg-dim">
                    Reference a key of a named source with <span class="font-mono">{{ '{{vault.<source>.KEY}'.'}' }}</span>.
                    Manage these sources in <span class="font-mono">coolify.json</span> or through the API.
                </p>
            </div>
        @endif
    </x-application.settings-section>
</div>
