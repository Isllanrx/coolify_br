<div class="w-full">
    @if ($limit_reached)
        <x-limit-reached name="servers" />
    @elseif ($current_step === 1)
        <div class="flex flex-col gap-6">
            <x-server.provider-token-picker provider="hostinger" providerLabel="Hostinger"
                :tokens="$available_tokens" />
            <p class="text-[11px] text-neutral-500 dark:text-fg-faint">
                {{ __('server.new_to_hostinger') }}
                <a href="https://www.hostinger.com/vps/coolify-hosting?ref=coolify.io" target="_blank"
                    rel="noopener noreferrer"
                    class="font-medium text-coollabs hover:underline dark:text-brand-light">{{ __('server.create_an_account') }}</a>
                {{ __('server.through_coolifys_affiliate_link') }}
            </p>
        </div>
    @elseif ($current_step === 2)
        <div wire:init="loadHostingerData">
            @if ($loading_data)
                <x-application.settings-section :title="__('server.loading_hostinger')"
                    :description="__('server.fetching_data_centers_plans_billing_periods')">
                    <div class="flex min-h-40 items-center justify-center">
                        <x-loading :text="__('server.loading_hostinger_data')" />
                    </div>
                </x-application.settings-section>
            @elseif ($provider_data_error)
                <x-application.settings-section :title="__('server.unable_to_load_hostinger')"
                    :description="__('server.the_selected_token_could_not_access')">
                    <x-callout type="error" :title="__('server.provider_request_failed')">
                        <pre class="mt-2 whitespace-pre-wrap break-words text-[11px]">{{ $provider_data_error }}</pre>
                    </x-callout>
                    <div class="mt-4">
                        <a class="button" href="{{ route('server.create.type', ['type' => 'hostinger']) }}"
                            {{ wireNavigate() }}>{{ __('server.select_another_token') }}</a>
                    </div>
                </x-application.settings-section>
            @else
                @php
                    $dataCenterOptions = collect($data_centers)->map(fn ($dataCenter) => [
                        'value' => $dataCenter['id'],
                        'label' => ($dataCenter['city'] ?? $dataCenter['name'] ?? $dataCenter['id'])
                            . (!empty($dataCenter['location']) ? ' · ' . strtoupper($dataCenter['location']) : ''),
                    ])->values()->all();
                    $priceOptions = collect($this->priceOptions)->map(fn ($price) => [
                        'value' => $price['id'],
                        'label' => $this->priceLabel($price),
                    ])->values()->all();
                    $templateOption = fn ($template) => [
                        'value' => $template['id'],
                        'label' => $template['name'] ?? $template['description'] ?? $template['id'],
                    ];
                    $osTemplateOptions = collect($this->osTemplates)->map($templateOption)->values()->all();
                    $appTemplateOptions = collect($this->appTemplates)->map($templateOption)->values()->all();
                    $privateKeyOptions = $private_keys->map(fn ($key) => [
                        'value' => $key->id,
                        'label' => $key->name,
                    ])->values()->all();
                    $postInstallScriptOptions = collect($post_install_scripts)->map(fn ($script) => [
                        'value' => $script['id'],
                        'label' => $script['name'],
                    ])->values()->all();
                @endphp

                <form wire:submit="submit" class="flex flex-col gap-6">
                    <x-application.settings-section :title="__('server.hostinger_server')"
                        :description="__('server.choose_the_data_center_plan_operating')">
                        <x-slot:actions>
                            <button type="submit" class="button button-highlighted"
                                wire:loading.attr="disabled" wire:target="submit"
                                @disabled(!$private_key_id)>
                                {{ __('server.buy_and_create') }}
                                <x-loading-on-button wire:loading wire:target="submit" />
                            </button>
                        </x-slot:actions>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="lg:col-span-2">
                                <x-forms.input id="server_name" :label="__('common.server_name_2')"
                                    :helper="__('server.a_friendly_name_shown_in_coolify')" />
                            </div>
                            <x-forms.listbox id="selected_data_center_id" :label="__('server.data_center')" required live
                                :placeholder="__('server.select_a_data_center')" :options="$dataCenterOptions" />
                            <x-forms.listbox id="selected_price_id" :label="__('server.plan_and_billing_period')" required live
                                :disabled="!$selected_data_center_id" :placeholder="__('server.select_a_plan')"
                                :options="$priceOptions" />
                            <x-forms.listbox id="selected_os_template_id" :label="__('server.operating_system')" required live
                                :disabled="!$selected_price_id" :placeholder="__('server.select_an_operating_system')"
                                :options="$osTemplateOptions" />
                            <x-forms.listbox id="selected_app_template_id" :label="__('server.operating_system_with_application')"
                                live :disabled="!$selected_price_id" :placeholder="__('server.or_select_an_operating_system_with')"
                                :options="$appTemplateOptions"
                                :helper="__('server.replaces_the_operating_system_selected_above')" />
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
                                    :helper="__('server.this_key_is_added_to_the_hostinger')" />
                            @endif
                        </div>
                    </x-application.settings-section>

                    <x-application.settings-section :title="__('server.advanced_options')"
                        :description="__('server.provider_backups_account_ssh_keys_and')">
                        <div class="flex flex-col gap-4">
                            <div class="-mx-2.5 grid justify-items-start gap-3 lg:grid-cols-2">
                                <x-forms.checkbox id="enable_backups" :label="__('server.enable_weekly_hostinger_backups_extra_cost')"
                                    :helper="__('server.hostinger_charges_extra_for_backups_check')" />
                            </div>
                            <x-forms.listbox :label="__('server.extra_ssh_keys')" id="selected_public_key_ids"
                                :helper="__('server.existing_keys_from_the_hostinger_account')" multiple searchable
                                :disabled="count($hostinger_public_keys) === 0" :searchPlaceholder="__('server.search_ssh_keys')"
                                :placeholder="count($hostinger_public_keys) ? __('server.select_ssh_keys') : __('server.no_account_keys_found')"
                                :options="collect($hostinger_public_keys)->map(fn ($publicKey) => ['value' => $publicKey['id'], 'label' => $publicKey['name']])->values()->all()" />
                            @if ($post_install_scripts)
                                <x-forms.listbox id="selected_post_install_script_id"
                                    :label="__('server.hostinger_post_install_script')"
                                    :placeholder="__('server.no_post_install_script')" :options="$postInstallScriptOptions"
                                    :helper="__('server.hostinger_runs_this_as_post_install')" />
                            @endif
                            <x-callout type="warning" :title="__('server.this_purchase_is_billed_by_hostinger')">
                                {{ __('server.the_vps_is_purchased_with_your') }}
                            </x-callout>
                        </div>
                    </x-application.settings-section>
                    @include('livewire.server.new.partials.image-scanning')
                </form>
            @endif
        </div>
    @endif
</div>
