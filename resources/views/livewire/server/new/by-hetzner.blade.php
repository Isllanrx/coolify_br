<div class="w-full">
    @if ($limit_reached)
        <x-limit-reached name="servers" />
    @elseif ($current_step === 1)
        <div class="flex flex-col gap-6">
            <x-server.provider-token-picker provider="hetzner" providerLabel="Hetzner"
                :tokens="$available_tokens" />
            <p class="text-[11px] text-neutral-500 dark:text-fg-faint">
                {{ __('server.new_to_hetzner') }}
                <a href="https://coolify.io/hetzner" target="_blank"
                    class="font-medium text-coollabs hover:underline dark:text-brand-light">{{ __('server.create_an_account') }}</a>
                {{ __('server.through_coolifys_affiliate_link') }}
            </p>
        </div>
    @elseif ($current_step === 2)
        <div wire:init="loadHetznerData">
            @if ($loading_data)
                <x-application.settings-section :title="__('server.loading_hetzner')"
                    :description="__('server.fetching_locations_server_types_images_and')">
                    <x-skeleton.form :fields="6" :label="__('server.loading_hetzner_data')" />
                </x-application.settings-section>
            @elseif ($provider_data_error)
                <x-application.settings-section :title="__('server.unable_to_load_hetzner')"
                    :description="__('server.the_selected_token_could_not_access')">
                    <x-callout type="error" :title="__('server.provider_request_failed')">
                        <pre class="mt-2 whitespace-pre-wrap break-words text-[11px]">{{ $provider_data_error }}</pre>
                    </x-callout>
                    <div class="mt-4">
                        <a class="button" href="{{ route('server.create.type', ['type' => 'hetzner']) }}"
                            {{ wireNavigate() }}>{{ __('server.select_another_token') }}</a>
                    </div>
                </x-application.settings-section>
            @else
                @php
                    $locationOptions = collect($locations)->map(fn ($location) => [
                        'value' => $location['name'],
                        'label' => $location['city'] . ' · ' . $location['country'],
                    ])->values()->all();
                    $serverTypeOptions = collect($this->availableServerTypes)->map(function ($type) {
                        $price = data_get($type, 'prices.0.price_monthly.gross');
                        $label = ($type['description'] ?? $type['name'])
                            . ' · ' . ($type['cores'] ?? '?') . ' vCPU'
                            . ' · ' . ($type['memory'] ?? '?') . ' GB RAM'
                            . ' · ' . ($type['disk'] ?? '?') . ' GB';
                        $label = $price ? $label . ' · €' . number_format($price, 2) . '/mo' : $label;
                        return [
                            'value' => $type['name'],
                            'label' => $type['out_of_stock'] ? $label . ' · Out of stock' : $label,
                            'disabled' => $type['out_of_stock'],
                        ];
                    })->values()->all();
                    $imageOptions = collect($this->availableImages)->map(fn ($image) => [
                        'value' => $image['id'],
                        'label' => ($image['description'] ?? $image['name'])
                            . (isset($image['architecture']) ? ' · ' . $image['architecture'] : ''),
                    ])->values()->all();
                    $privateKeyOptions = $private_keys->map(fn ($key) => [
                        'value' => $key->id,
                        'label' => $key->name,
                    ])->values()->all();
                    $scriptOptions = collect([
                        ['value' => '', 'label' => __('server.start_with_an_empty_script')],
                        ...$saved_cloud_init_scripts->map(fn ($script) => [
                            'value' => $script->id,
                            'label' => $script->name,
                        ])->all(),
                    ])->all();
                @endphp

                <form wire:submit="submit" class="flex flex-col gap-6">
                    <x-application.settings-section :title="__('server.hetzner_server')"
                        :description="__('server.choose_the_location_hardware_operating_system')">
                        <x-slot:actions>
                            <button type="submit"
                                class="button button-highlighted"
                                @disabled(!$private_key_id)>
                                {{ __('server.buy_and_create') }}
                                @if ($this->selectedServerPrice)
                                    <span class="opacity-70">· {{ $this->selectedServerPrice }}/mo</span>
                                @endif
                            </button>
                        </x-slot:actions>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="lg:col-span-2">
                                <x-forms.input id="server_name" :label="__('common.server_name_2')"
                                    :helper="__('server.a_friendly_name_shown_in_coolify_2')" />
                            </div>
                            <x-forms.listbox id="selected_location" :label="__('server.location')" required live
                                :placeholder="__('server.select_a_location')" :options="$locationOptions" />
                            <x-forms.listbox id="selected_server_type" :label="__('server.server_type')" required live
                                :disabled="!$selected_location" :placeholder="__('server.select_a_server_type')"
                                :options="$serverTypeOptions" />
                            <x-forms.listbox id="selected_image" :label="__('common.image')" required
                                :disabled="!$selected_server_type" :placeholder="__('server.select_an_image')"
                                :options="$imageOptions" />
                            @if ($private_keys->isEmpty())
                                <div>
                                    <label class="mb-1.5 flex w-fit items-center gap-1.5">{{ __('common.private_key_2') }}
                                        <x-highlighted text="*" />
                                    </label>
                                    <div
                                        class="flex min-h-8 items-center justify-between gap-3 rounded-lg border border-warning/30 bg-warning/5 px-3 py-2">
                                        <span class="text-[11px] text-neutral-600 dark:text-fg-dim">{{ __('server.a_private_key_is_required') }}</span>
                                        <x-modal-input :title="__('server.new_private_key')">
                                            <x-slot:content>
                                                <button type="button" class="button">{{ __('server.create_key') }}</button>
                                            </x-slot:content>
                                            <livewire:security.private-key.create :modal_mode="true" from="server" />
                                        </x-modal-input>
                                    </div>
                                </div>
                            @else
                                <x-forms.listbox id="private_key_id" :label="__('common.private_key_2')" required
                                    :placeholder="__('common.select_a_private_key')" :options="$privateKeyOptions"
                                    :helper="__('server.this_key_is_added_to_the_hetzner')" />
                            @endif
                        </div>
                    </x-application.settings-section>

                    <x-application.settings-section :title="__('server.advanced_options')"
                        :description="__('server.provider_ssh_keys_networking_backups_and')">
                        @if (count($this->advancedHetznerOptionsSummary) > 0)
                            <div class="mb-4 flex flex-wrap gap-1.5">
                                @foreach ($this->advancedHetznerOptionsSummary as $summaryItem)
                                    <span
                                        class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600 dark:bg-white/[0.06] dark:text-fg-dim">
                                        {{ $summaryItem }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-col gap-4">
                            <x-forms.listbox :label="__('server.extra_ssh_keys')" id="selectedHetznerSshKeyIds"
                                :helper="__('server.existing_keys_from_the_hetzner_account')" multiple searchable
                                :disabled="count($hetznerSshKeys) === 0" :searchPlaceholder="__('server.search_ssh_keys')"
                                :placeholder="count($hetznerSshKeys) ? __('server.select_ssh_keys') : __('server.no_account_keys_found')"
                                :options="collect($hetznerSshKeys)->map(fn ($sshKey) => ['value' => $sshKey['id'], 'label' => $sshKey['name']])->values()->all()" />

                            <div class="grid gap-4 lg:grid-cols-2">
                                <x-forms.listbox :label="__('server.firewalls')" id="selectedHetznerFirewallIds"
                                    multiple searchable :disabled="count($hetznerFirewalls) === 0"
                                    :searchPlaceholder="__('server.search_firewalls')"
                                    :placeholder="count($hetznerFirewalls) ? __('server.select_firewalls') : __('server.no_firewalls_found')"
                                    :options="collect($hetznerFirewalls)->map(fn ($firewall) => ['value' => $firewall['id'], 'label' => $firewall['name']])->values()->all()" />
                                <x-forms.listbox :label="__('server.private_networks')" id="selectedHetznerNetworkIds"
                                    multiple searchable :disabled="count($this->availableNetworks) === 0"
                                    :searchPlaceholder="__('server.search_networks')"
                                    :placeholder="count($this->availableNetworks) ? __('server.select_networks') : __('server.no_compatible_networks')"
                                    :options="collect($this->availableNetworks)->map(fn ($network) => [
                                        'value' => $network['id'],
                                        'label' => $network['name'],
                                        'description' => $network['ip_range'],
                                    ])->values()->all()" />
                            </div>

                            <div class="grid justify-items-start gap-3 lg:grid-cols-3">
                                <x-forms.checkbox id="enable_ipv4" :label="__('server.enable_ipv4')" />
                                <x-forms.checkbox id="enable_ipv6" :label="__('server.enable_ipv6')" />
                                <x-forms.checkbox id="enable_backups" :label="__('server.enable_hetzner_backups')"
                                    :helper="__('server.adds_20_to_the_provider_server')" />
                            </div>

                            <div class="border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                                @if (!$show_cloud_init_script && blank($cloud_init_script) && blank($selected_cloud_init_script_id))
                                    <button type="button" class="button" wire:click="showCloudInitScript">
                                        <x-reicon name="plus" class="size-3.5" />
                                        {{ __('server.add_cloud_init_script') }}
                                    </button>
                                @else
                                    <div class="flex flex-col gap-4">
                                        <div class="grid items-end gap-3 lg:grid-cols-[minmax(0,1fr)_auto]">
                                            <x-forms.listbox id="selected_cloud_init_script_id"
                                                :label="__('server.saved_cloud_init_script')" live :options="$scriptOptions" />
                                            <button type="button" class="button"
                                                wire:click="clearCloudInitScript">{{ __('server.clear') }}</button>
                                        </div>
                                        <x-forms.textarea id="cloud_init_script" :label="__('server.cloud_init_script')"
                                            rows="8" monospace />
                                        <div class="grid items-end gap-4 lg:grid-cols-2">
                                            <x-forms.checkbox id="save_cloud_init_script"
                                                :label="__('server.save_this_script_for_later')" />
                                            @if ($save_cloud_init_script)
                                                <x-forms.input id="cloud_init_script_name" :label="__('server.saved_script_name')" />
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </x-application.settings-section>
                    @include('livewire.server.new.partials.image-scanning')
                </form>
            @endif
        </div>
    @endif
</div>
