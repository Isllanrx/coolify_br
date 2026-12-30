<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.ca_certificate') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="ca-certificate" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            <x-application.settings-section id="server-ca-overview-section" :title="__('server.ca_certificate_2')"
                :helper="__('server.manage_the_certificate_authority_used_to')">
                <x-slot:actions>
                    @if ($certificateValidUntil)
                        <x-status-badge
                            :status="now()->gt($certificateValidUntil)
                                ? __('common.expired')
                                : (now()->addDays(30)->gt($certificateValidUntil) ? __('server.expiring_soon') : __('server.valid'))"
                            :type="now()->gt($certificateValidUntil) || now()->addDays(30)->gt($certificateValidUntil)
                                ? 'error'
                                : 'success'" />
                    @endif
                </x-slot:actions>

                <x-callout type="info" :title="__('server.using_this_certificate')">
                    {{ __('server.mount_the_ca_certificate_into_containers') }}
                    <a class="font-medium underline" href="https://coolify.io/docs/databases/ssl" target="_blank">
                        {{ __('server.read_the_ssl_guide') }}
                    </a>
                </x-callout>

                <div class="mt-4">
                    <p class="mb-1.5 text-xs font-medium text-neutral-500 dark:text-fg-dim">{{ __('server.read_only_bind_mount') }}</p>
                    <x-forms.copy-input
                        text="- /data/coolify/ssl/coolify-ca.crt:/etc/ssl/certs/coolify-ca.crt:ro" />
                </div>
            </x-application.settings-section>

            <x-application.settings-section id="server-ca-content-section" :title="__('server.certificate_content')"
                :helper="__('server.review_or_replace_the_pem_certificate')">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        @can('view', $server)
                            <x-forms.button wire:click="toggleCertificate" type="button">
                                {{ $showCertificate ? __('server.hide_certificate') : __('server.show_certificate') }}
                            </x-forms.button>
                        @endcan
                        @can('update', $server)
                            <x-modal-confirmation :title="__('server.confirm_changing_of_ca_certificate')"
                                :buttonTitle="__('server.save_certificate_2')" submitAction="saveCaCertificate" :actions="[
                                    __('server.this_overwrites_data_coolify_ssl_coolify'),
                                    __('server.database_certificates_on_this_server_will'),
                                    __('server.you_must_redeploy_affected_databases_and'),
                                ]" confirmationText="/data/coolify/ssl/coolify-ca.crt"
                                :shortConfirmationLabel="__('server.ca_certificate_path')"
                                :step3ButtonText="__('server.save_certificate')" />
                            <x-modal-confirmation :title="__('server.confirm_regenerate_certificate')"
                                :buttonTitle="__('server.regenerate')" submitAction="regenerateCaCertificate" :actions="[
                                    __('server.this_replaces_the_current_ca_certificate'),
                                    __('server.database_certificates_on_this_server_will_be'),
                                    __('server.you_must_redeploy_affected_databases_and'),
                                ]" confirmationText="/data/coolify/ssl/coolify-ca.crt"
                                :shortConfirmationLabel="__('server.ca_certificate_path')"
                                :step3ButtonText="__('server.regenerate_certificate')" />
                        @endcan
                    </div>
                </x-slot:actions>

                @if ($showCertificate)
                    <x-forms.textarea canGate="update" :canResource="$server" id="certificateContent"
                        rows="15" :label="__('server.pem_certificate')"
                        :placeholder="__('server.paste_or_edit_ca_certificate_content')" />
                @else
                    <div
                        class="flex min-h-72 flex-col items-center justify-center rounded-lg bg-neutral-100/70 px-6 text-center ring-1 ring-neutral-200 dark:bg-black/20 dark:ring-white/[0.08]">
                        <x-reicon name="keys" class="size-8 text-neutral-300 dark:text-fg-faint" />
                        <p class="mt-3 text-sm font-medium text-neutral-950 dark:text-fg">{{ __('server.certificate_hidden') }}</p>
                        <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                            {{ __('server.show_the_certificate_to_review_or') }}
                        </p>
                    </div>
                @endif
            </x-application.settings-section>
        </div>
    </div>
</div>
