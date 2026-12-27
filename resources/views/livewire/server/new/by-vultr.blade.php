<div class="w-full">
    @if ($limit_reached)
        <x-limit-reached name="servers" />
    @elseif ($current_step === 1)
        <div class="flex flex-col gap-6">
            <x-server.provider-token-picker provider="vultr" providerLabel="Vultr"
                :tokens="$available_tokens" />
            <p class="text-[11px] text-neutral-500 dark:text-fg-faint">
                {{ __('server.new_to_vultr') }}
                <a href="https://coolify.io/vultr" target="_blank"
                    class="font-medium text-coollabs hover:underline dark:text-brand-light">{{ __('server.create_an_account') }}</a>
                {{ __('server.through_coolifys_affiliate_link') }}
            </p>
        </div>
    @elseif ($current_step === 2)
        <div wire:init="loadVultrData">
            @if ($loading_data)
                <x-application.settings-section :title="__('server.loading_vultr')"
                    :description="__('server.fetching_regions_plans_operating_systems_and')">
                    <x-skeleton.form :fields="6" :label="__('server.loading_vultr_data')" />
                </x-application.settings-section>
            @elseif ($provider_data_error)
                <x-application.settings-section :title="__('server.unable_to_load_vultr')"
                    :description="__('server.the_selected_token_could_not_access')">
                    <x-callout type="error" :title="__('server.provider_request_failed')">
                        <pre class="mt-2 whitespace-pre-wrap break-words text-[11px]">{{ $provider_data_error }}</pre>
                    </x-callout>
                    <div class="mt-4">
                        <a class="button" href="{{ route('server.create.type', ['type' => 'vultr']) }}"
                            {{ wireNavigate() }}>{{ __('server.select_another_token') }}</a>
                    </div>
                </x-application.settings-section>
            @else
                @php
                    $regionOptions = collect($regions)->map(fn ($region) => [
                        'value' => $region['id'],
                        'label' => ($region['city'] ?? $region['id']) . ' · ' . ($region['country'] ?? $region['id']),
                    ])->values()->all();
                    $planOptions = collect($this->availablePlans)->map(function ($plan) {
                        $label = $plan['id']
                            . ' · ' . ($plan['vcpu_count'] ?? '?') . ' vCPU'
                            . ' · ' . (isset($plan['ram']) ? number_format($plan['ram'] / 1024, 1) : '?') . ' GB RAM'
                            . ' · ' . ($plan['disk'] ?? '?') . ' GB';
                        return [
                            'value' => $plan['id'],
                            'label' => isset($plan['monthly_cost'])
                                ? $label . ' · $' . number_format((float) $plan['monthly_cost'], 2) . '/mo'
                                : $label,
                        ];
                    })->values()->all();
                    $osOptions = collect($operatingSystems)->map(fn ($os) => [
                        'value' => $os['id'],
                        'label' => $os['name'],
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
                    <x-application.settings-section :title="__('server.vultr_server')"
                        :description="__('server.choose_the_region_plan_operating_system')">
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
                            <x-forms.listbox id="selected_region" :label="__('common.region')" required live
                                :placeholder="__('server.select_a_region')" :options="$regionOptions" />
                            <x-forms.listbox id="selected_plan" :label="__('common.plan')" required live
                                :disabled="!$selected_region" :placeholder="__('server.select_a_plan')"
                                :options="$planOptions" />
                            <x-forms.listbox id="selected_os_id" :label="__('server.operating_system')" required
                                :placeholder="__('server.select_an_operating_system')" :options="$osOptions" />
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
                                    :helper="__('server.this_key_is_added_to_the_vultr')" />
                            @endif
                        </div>
                    </x-application.settings-section>

                    <x-application.settings-section :title="__('server.advanced_options')"
                        :description="__('server.provider_ssh_keys_networking_and_cloud')">
                        @if (count($this->advancedVultrOptionsSummary) > 0)
                            <div class="mb-4 flex flex-wrap gap-1.5">
                                @foreach ($this->advancedVultrOptionsSummary as $summaryItem)
                                    <span
                                        class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600 dark:bg-white/[0.06] dark:text-fg-dim">
                                        {{ $summaryItem }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-col gap-4">
                            <x-forms.listbox :label="__('server.extra_ssh_keys')" id="selectedVultrSshKeyIds"
                                :helper="__('server.existing_keys_from_the_vultr_account')" multiple searchable
                                :disabled="count($vultrSshKeys) === 0" :searchPlaceholder="__('server.search_ssh_keys')"
                                :placeholder="count($vultrSshKeys) ? __('server.select_ssh_keys') : __('server.no_account_keys_found')"
                                :options="collect($vultrSshKeys)->map(fn ($sshKey) => ['value' => $sshKey['id'], 'label' => $sshKey['name']])->values()->all()" />

                            <div class="grid justify-items-start gap-3 lg:grid-cols-2">
                                <x-forms.checkbox id="enable_ipv6" :label="__('server.enable_ipv6')" />
                                <x-forms.checkbox id="disable_public_ipv4" :label="__('server.disable_public_ipv4')" />
                            </div>

                            <div class="border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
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
                            </div>
                        </div>
                    </x-application.settings-section>
                    @include('livewire.server.new.partials.image-scanning')
                </form>
            @endif
        </div>
    @endif
</div>
