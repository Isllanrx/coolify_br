<div>
    <x-slot:title>
        {{ __('common.advanced_settings') }} | Coolify
    </x-slot>

    <x-settings.layout>
        <form wire:submit="submit" class="application-settings-form flex min-w-0 flex-col gap-6">
            {{-- Scope dirty tracking to fields that need an explicit Save. Instant-save
                 listboxes (API, MCP, telemetry, …) update the snapshot on the server
                 immediately; without wire:target they briefly flash this bar. --}}
            <x-unsaved-bar action="submit"
                targets="custom_dns_servers,allowed_ips,trusted_proxies,webhook_allowed_internal_hosts,webhook_allow_localhost,domain_connect_private_key,image_cdn_url" />

            <x-application.settings-section id="access-section" :title="__('settings.access_and_api')">
                <div class="grid gap-4 lg:grid-cols-2">
                     <x-forms.listbox id="is_registration_enabled" :label="__('settings.registration')"
                        :helper="__('settings.allow_users_to_create_their_own')"
                        onChange="instantSave" :options="[
                            ['value' => true, 'label' => __('settings.anyone_can_register')],
                            ['value' => false, 'label' => __('settings.registration_disabled')],
                         ]" />
                     <x-forms.listbox canGate="update" :canResource="$settings"
                         id="disable_registration_when_oauth_enabled" :label="__('settings.password_registration_with_oauth')"
                         :helper="__('settings.hide_password_registration_whenever_at_least')"
                         onChange="instantSave" :options="[
                             ['value' => false, 'label' => __('settings.allow_password_registration')],
                             ['value' => true, 'label' => __('settings.disable_when_oauth_is_enabled')],
                         ]" />
                    <x-forms.listbox id="disable_two_step_confirmation" :label="__('settings.destructive_action_confirmation')"
                        :helper="__('settings.choose_whether_destructive_actions_require_password')"
                        onChange="instantSave" :options="[
                            ['value' => false, 'label' => __('settings.require_two_step_confirmation')],
                            ['value' => true, 'label' => __('settings.skip_two_step_confirmation')],
                        ]" />
                    <x-forms.listbox canGate="update" :canResource="$settings" id="is_passkey_enabled" :label="__('common.passkeys')"
                        :helper="__('settings.let_users_sign_in_with_a')"
                        onChange="instantSave" :options="[
                            ['value' => true, 'label' => __('common.enabled')],
                            ['value' => false, 'label' => __('common.disabled')],
                        ]" />
                </div>
                <x-application.settings-subsection id="api-section" :title="__('settings.api_and_mcp')">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-forms.listbox id="is_api_enabled" :label="__('settings.api_access')"
                            :helper="__('settings.allow_authenticated_requests_to_the_coolify')" onChange="instantSave"
                            :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                        <x-forms.listbox id="is_mcp_server_enabled" :label="__('common.mcp_server')"
                            :helper="__('settings.expose_the_authenticated_streamable_http_endpoint')" onChange="instantSave"
                            :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                        <x-forms.listbox id="is_terminal_api_enabled" :label="__('common.terminal_api')"
                            :helper="__('settings.allows_api_tokens_with_the_terminal')"
                            onChange="instantSave" :options="[
                                ['value' => true, 'label' => 'Enabled'],
                                ['value' => false, 'label' => 'Disabled'],
                            ]" />
                        <div class="lg:col-span-2">
                            <x-forms.input id="allowed_ips" :label="__('settings.allowed_ips')"
                                :helper="__('settings.applies_to_the_rest_api_and')"
                                placeholder="192.168.1.100, 10.0.0.0/8" />
                        </div>
                        <div class="lg:col-span-2">
                            <x-forms.input id="trusted_proxies" :label="__('settings.trusted_proxies')"
                                :helper="__('settings.reverse_proxies_whose_x_forwarded_for')"
                                :placeholder="__('settings.coolify_proxy_172_18_0_1')" />
                        </div>
                    </div>
                    @if ($is_api_enabled && (empty($allowed_ips) || in_array('0.0.0.0', array_map('trim', explode(',', $allowed_ips ?? '')))))
                        <x-callout type="warning" :title="__('settings.api_access_is_open_to_every')" class="mt-4">
                            {{ __('settings.restrict_the_allowlist_before_using_api') }}
                        </x-callout>
                    @endif
                    @if ($is_mcp_server_enabled)
                        <x-callout type="info" :title="__('settings.mcp_endpoint')" class="mt-4">
                            <div class="flex items-center gap-1">
                                <code>{{ url('/mcp') }}</code>
                                <x-copy-button :value="url('/mcp')" :label="__('settings.copy_mcp_endpoint')" />
                            </div>
                            {!! __('settings.authenticate_with_a_bearer_token_from', ['link' => '<a href="'.route('security.api-tokens').'" class="font-medium underline" '.wireNavigate().'>'.e(__('settings.keys_tokens_api_tokens')).'</a>']) !!}
                        </x-callout>
                    @endif
                </x-application.settings-subsection>
            </x-application.settings-section>

            <x-application.settings-section id="network-section" :title="__('common.network')"
                :helper="__('settings.domain_validation_and_the_internal_targets')">
                <x-application.settings-subsection first id="dns-section" :title="__('settings.dns_validation')">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-forms.listbox id="is_dns_validation_enabled" :label="__('settings.dns_validation')"
                            :helper="__('settings.validate_custom_domains_before_deployment')" onChange="instantSave" :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                        <x-forms.input id="custom_dns_servers" :label="__('settings.custom_dns_servers')"
                            :helper="__('settings.comma_separated_resolvers_leave_empty_to')"
                            placeholder="1.1.1.1, 8.8.8.8" />
                    </div>
                </x-application.settings-subsection>
                @if (isCloud())
                    <x-application.settings-subsection id="domain-connect-section" :title="__('settings.domain_connect')"
                        :helper="__('settings.optional_rsa_private_key_used_to')">
                        <div class="grid gap-4">
                            <x-forms.input id="domain_connect_private_key" type="password" allowToPeak
                                :label="__('settings.domain_connect_private_key_pem')"
                                :helper="__('settings.paste_a_pem_private_key_to')"
                                :placeholder="__('settings.begin_private_key')" />
                            @if (filled(data_get($settings, 'domain_connect_private_key')))
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="__('settings.key_configured')" type="success" />
                                    <x-forms.button type="button" wire:click="clearDomainConnectPrivateKey" isError>
                                        {{ __('settings.remove_key') }}
                                    </x-forms.button>
                                </div>
                            @elseif (filled(config('services.domain_connect.private_key')))
                                <x-status-badge :status="__('settings.using_domain_connect_private_key_from')" type="neutral" />
                            @else
                                <x-callout type="info" :title="__('common.not_configured')">
                                    {{ __('settings.automated_cloudflare_dns_domain_connect_stays') }}
                                </x-callout>
                            @endif
                        </div>
                    </x-application.settings-subsection>
                    <x-application.settings-subsection id="server-validation-section" :title="__('common.server_validation')"
                        :helper="__('settings.limits_failed_ssh_validations_so_users')">
                        <div class="grid gap-4 lg:grid-cols-3">
                            <x-forms.input id="server_validation_rate_limit_seconds" type="number" min="60" max="86400"
                                :label="__('settings.rate_limit_window_seconds')"
                                :helper="__('settings.the_period_in_which_coolify_counts')" />
                            <x-forms.input id="server_validation_max_failures_per_ip" type="number" min="1" max="1000"
                                :label="__('settings.max_failed_validations_per_ip')"
                                :helper="__('settings.for_one_target_ip_from_all')" />
                            <x-forms.input id="server_validation_max_failures_per_team" type="number" min="1" max="10000"
                                :label="__('settings.max_failed_validations_per_team')"
                                :helper="__('settings.for_one_team_to_all_ips')" />
                        </div>
                    </x-application.settings-subsection>
                @endif
                <x-application.settings-subsection id="endpoint-section" :title="__('settings.outbound_endpoints')">
                    <div class="flex flex-col gap-4">
                        <x-forms.textarea id="webhook_allowed_internal_hosts" rows="4"
                            :label="__('settings.allowed_internal_targets')"
                            :helper="__('settings.hostnames_ips_or_cidr_ranges_separated')"
                            :placeholder="__('settings.hooks_company_local_10_50_0')" />
                        <div class="max-w-md">
                            <x-forms.listbox id="webhook_allow_localhost" :label="__('settings.localhost_targets')"
                                :helper="__('settings.loopback_targets_must_also_be_present')" :options="[
                                    ['value' => true, 'label' => __('settings.allowed')],
                                    ['value' => false, 'label' => __('settings.blocked')],
                                ]" />
                        </div>
                    </div>
                </x-application.settings-subsection>
            </x-application.settings-section>

            <x-application.settings-section id="interface-section" :title="__('settings.interface_and_telemetry')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.listbox id="is_wire_navigate_enabled" :label="__('common.navigation')"
                        :helper="__('settings.prefetch_pages_and_navigate_without_full')" onChange="instantSave" :options="[
                            ['value' => true, 'label' => __('settings.spa_navigation')],
                            ['value' => false, 'label' => __('settings.full_page_navigation')],
                        ]" />
                    <x-forms.listbox id="do_not_track" :label="__('settings.anonymous_telemetry')"
                        :helper="__('settings.control_installation_counting_and_error_reports')" onChange="instantSave" :options="[
                            ['value' => false, 'label' => __('common.enabled')],
                            ['value' => true, 'label' => __('common.disabled')],
                        ]" />
                    <div class="flex flex-col gap-2">
                        <x-forms.listbox id="is_sponsorship_popup_enabled" :label="__('settings.sponsorship_reminders')"
                            :helper="__('settings.show_the_monthly_project_sponsorship_reminder')" onChange="instantSave" :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                        @if (isDev())
                            <x-forms.button type="button" @click="$dispatch('show-sponsorship-reminder')">
                                {{ __('settings.show_sponsorship_reminder') }}
                            </x-forms.button>
                        @endif
                    </div>
                </div>
            </x-application.settings-section>

            <x-application.settings-section id="storage-section" :title="__('common.storage')"
                :helper="__('settings.where_coolify_stores_uploaded_images_and')">
                <x-application.settings-subsection first id="avatar-storage-section" :title="__('settings.image_storage')"
                    :helper="__('settings.choose_where_compressed_profile_pictures_and')">
                    <div class="flex max-w-md flex-col gap-4">
                        <x-forms.listbox id="avatar_storage" :label="__('settings.storage_destination')" onChange="instantSave"
                            :options="$avatar_storage_options" />
                        <x-forms.input id="image_cdn_url" :label="__('settings.image_cdn_url')"
                            :helper="__('settings.optional_public_url_for_example_a')" placeholder="https://images.example.com" />
                    </div>
                    @if (count($avatar_storage_options) === 1)
                        <x-callout type="info" :title="__('settings.no_usable_s3_storage_configured')" class="mt-4">
                            {{ __('settings.add_and_test_an_s3_compatible') }}
                        </x-callout>
                    @endif
                </x-application.settings-subsection>
                <x-application.settings-subsection id="file-download-storage-section" :title="__('settings.file_downloads')"
                    :helper="__('settings.choose_how_files_from_the_container')">
                    <div class="flex max-w-md flex-col gap-4">
                        <x-forms.listbox id="file_download_storage" :label="__('settings.download_method')" onChange="instantSave"
                            :options="[
                                ['value' => 'stream', 'label' => __('settings.stream_through_coolify')],
                                ...array_values(array_filter($avatar_storage_options, fn ($option) => $option['value'] !== 'local')),
                            ]" />
                    </div>
                    <x-callout type="info" :title="__('settings.bucket_auto_delete_rule')" class="mt-4">
                        {!! __('settings.when_you_select_an_s3_storage', ['path' => '<span class="font-mono">coolify-file-downloads/</span>']) !!}
                    </x-callout>
                </x-application.settings-subsection>
                <x-application.settings-subsection id="upload-storage-section" :title="__('settings.uploads')"
                    :helper="__('settings.choose_where_files_go_that_users')">
                    <div class="flex max-w-md flex-col gap-4">
                        <x-forms.listbox id="upload_storage" :label="__('settings.upload_storage')" onChange="instantSave"
                            :options="[
                                ['value' => 'local', 'label' => 'Upload to Coolify'],
                                ...array_values(array_filter($avatar_storage_options, fn ($option) => $option['value'] !== 'local')),
                            ]" />
                    </div>
                    <x-callout type="info" :title="__('settings.bucket_rules')" class="mt-4">
                        When you select an S3 storage, Coolify adds a CORS rule that allows <span class="font-mono">{{ __('settings.put') }}</span>
                        from <span class="font-mono">{{ rtrim(base_url(), '/') }}</span>, and a lifecycle rule that deletes objects under
                        <span class="font-mono">coolify-uploads/</span> after 1 day, as a safety net. If your S3 provider does not
                        accept these API calls, add the CORS rule yourself. The bucket must be reachable from the browsers of your users
                        and from your servers.
                    </x-callout>
                </x-application.settings-subsection>
            </x-application.settings-section>

        </form>
        <div class="mt-6">
            <livewire:settings.custom-theme />
        </div>
    </x-settings.layout>
</div>
