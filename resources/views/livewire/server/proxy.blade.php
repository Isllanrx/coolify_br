@php use App\Enums\ProxyTypes; @endphp

<div class="application-settings-form flex w-full flex-col gap-6">
    @if ($server->proxyType())
        @if ($selectedProxy !== 'NONE')
            <form wire:submit="submit" class="contents">
                <x-unsaved-bar action="submit" />

                <fieldset class="contents" wire:loading.attr="disabled"
                    wire:target="submit,resetProxyConfiguration">

                <x-application.settings-section id="server-proxy-overview-section" :title="__('server.proxy_configuration_2')"
                    :helper="__('server.configure_the_reverse_proxy_and_request')">
                    <x-slot:actions>
                        <div class="flex items-center gap-2">
                            <x-status-badge :status="str($server->proxy->status)->headline()"
                                :type="str($server->proxy->status)->contains('running') ? 'success' : 'neutral'" />
                            @if ($server->proxy->status === 'exited' || $server->proxy->status === 'removing')
                                @can('update', $server)
                                    <x-modal-confirmation :title="__('server.confirm_proxy_switching')"
                                        :buttonTitle="__('server.switch_proxy_2')" submitAction="changeProxy"
                                        :actions="[__('server.custom_proxy_configurations_may_be_reset')]"
                                        :warningMessage="__('server.review_the_proxy_switching_guide_before')"
                                        :step2ButtonText="__('server.switch_proxy')" :confirmWithText="false"
                                        :confirmWithPassword="false" />
                                @endcan
                            @else
                                <x-forms.button canGate="update" :canResource="$server"
                                    wire:click="$dispatch('error', {{ Js::from(__('server.the_running_proxy_must_be_stopped')) }})">
                                    {{ __('server.switch_proxy_2') }}
                                </x-forms.button>
                            @endif
                        </div>
                    </x-slot:actions>

                    @if (
                        $server->proxy->last_applied_settings &&
                            $server->proxy->last_saved_settings !== $server->proxy->last_applied_settings)
                        <x-callout type="warning" :title="__('common.your_configuration_changed_please_restart_the')" />
                    @elseif ($server->hasPendingProxyConfiguration())
                        <x-callout type="warning" :title="__('server.restart_required')">
                            {{ __('server.restart_the_proxy_to_apply_tls') }}
                        </x-callout>
                    @else
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                                <x-reicon name="servers" class="size-4" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-neutral-950 dark:text-fg">
                                    {{ str($server->proxyType())->title() }}
                                </p>
                                <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                                    {{ __('server.saved_and_running_configuration_are_synchronized') }}
                                </p>
                            </div>
                        </div>
                    @endif
                </x-application.settings-section>

                <x-application.settings-section id="server-proxy-routing-section" :title="__('server.routing_behavior')"
                    :helper="__('server.control_generated_labels_and_requests_that')">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-forms.listbox id="generateExactLabels" :label="__('server.generated_labels')"
                            :helper="__('server.all_supported_proxies_traefik_and_caddy')"
                            onChange="instantSave" :options="[
                                ['value' => false, 'label' => __('server.labels_for_all_supported_proxies')],
                                ['value' => true, 'label' => __('server.labels_for_the_active_proxy_only')],
                            ]" />
                        <x-forms.listbox id="redirectEnabled" :label="__('server.unknown_requests')"
                            :helper="__('server.control_the_503_response_for_unknown')"
                            onChange="instantSaveRedirect" :options="[
                                ['value' => false, 'label' => __('server.return_the_default_503_response')],
                                ['value' => true, 'label' => __('server.use_custom_request_handling')],
                            ]" />
                        @if ($redirectEnabled)
                            <x-forms.input canGate="update" :canResource="$server"
                                placeholder="https://app.coolify.io" id="redirectUrl"
                                :label="__('server.redirect_url')"
                                :helper="__('server.leave_empty_to_return_a_503')" />
                        @endif
                        @if ($server->proxyType() === ProxyTypes::TRAEFIK->value)
                            <x-forms.input canGate="update" :canResource="$server" placeholder="letsencrypt"
                                id="certificateResolver" :label="__('common.certificate_resolver')"
                                :helper="__('server.traefik_certificate_resolver_for_generated_https')" />
                        @endif
                    </div>
                    @if ($redirectEnabled && ! $server->isSwarm())
                        <div class="mt-4 flex flex-col gap-2">
                            <x-forms.textarea canGate="update" :canResource="$server" id="customErrorPage" rows="10"
                                monospace :label="__('server.custom_error_page_html')"
                                :placeholder="__('server.leave_empty_to_use_the_coolify')"
                                :helper="__('server.one_self_contained_html_file_max', ['size' => \App\Models\Server::PROXY_ERROR_PAGE_MAX_BYTES / 1024])" />
                            @can('update', $server)
                                <div class="flex gap-2">
                                    <x-forms.button type="button" wire:click="resetCustomErrorPage">{{ __('common.reset_to_default') }}</x-forms.button>
                                </div>
                            @endcan
                        </div>
                    @endif
                </x-application.settings-section>

                @php
                    $proxyTitle =
                        $server->proxyType() === ProxyTypes::TRAEFIK->value
                            ? __('server.traefik_configuration')
                            : __('server.caddy_configuration');
                @endphp

                @if ($server->proxyType() === ProxyTypes::TRAEFIK->value || $server->proxyType() === 'CADDY')
                    <x-application.settings-section id="server-proxy-file-section" :title="$proxyTitle"
                        x-init="$wire.loadProxyConfiguration()"
                        :helper="__('server.edit_the_generated_proxy_compose_configuration')">
                        <x-slot:actions>
                            @can('update', $server)
                                @if ($proxySettings)
                                    <x-modal-confirmation :title="__('server.reset_proxy_configuration')"
                                        :buttonTitle="__('server.reset_configuration_2')"
                                        submitAction="resetProxyConfiguration" :actions="[
                                            __('server.reset_the_proxy_configuration_to_coolify'),
                                            __('server.remove_custom_ports_entrypoints_and_other'),
                                        ]" confirmationText="{{ $server->name }}"
                                        :confirmationLabel="__('server.confirm_by_entering_the_server_name')"
                                        :shortConfirmationLabel="__('common.server_name')"
                                        :step2ButtonText="__('server.reset_configuration')"
                                        :confirmWithPassword="false" :confirmWithText="true" />
                                @endif
                            @endcan
                        </x-slot:actions>

                        @if ($server->proxyType() === ProxyTypes::TRAEFIK->value)
                            @if ($this->traefikVersionForWarning === 'latest')
                                <x-callout type="warning" :title="__('server.unpinned_traefik_version')">
                                    {!! __('server.the_proxy_uses_the_latest_tag', ['latest' => '<span class="font-mono">latest</span>', 'pinned' => '<span class="font-mono">traefik:'.e($this->latestTraefikVersion).'</span>']) !!}
                                </x-callout>
                            @endif
                            @if ($this->isTraefikOutdated)
                                <x-callout type="warning" :title="__('server.traefik_patch_update_available')">
                                    {{ __('server.label_v_version_the_latest_patch', ['label' => $server->detected_traefik_version ? __('server.running_version') : __('server.configured_image'), 'version' => ltrim($this->traefikVersionForWarning, 'v'), 'latest' => $this->latestTraefikVersion]) }}
                                    <a class="font-medium underline"
                                        href="https://coolify.io/docs/core/networking/proxy/traefik/update"
                                        target="_blank">{{ __('server.learn_how_to_update_traefik') }}</a>
                                </x-callout>
                            @endif
                            @if ($this->newerTraefikBranchAvailable)
                                <x-callout type="info" :title="__('server.new_traefik_minor_version_available')">
                                    {{ __('server.version_is_available_latest_patch_latest', ['version' => $this->newerTraefikBranchAvailable, 'latest' => $this->latestNewerTraefikVersion]) }}
                                    <a class="font-medium underline"
                                        href="https://coolify.io/docs/core/networking/proxy/traefik/update"
                                        target="_blank">{{ __('server.learn_how_to_update_traefik') }}</a>
                                </x-callout>
                            @endif
                        @elseif ($this->outdatedCaddyImage)
                            <x-server.caddy-image-outdated-callout :image="$this->outdatedCaddyImage" />
                        @endif

                        <div wire:loading.flex wire:target="loadProxyConfiguration" role="status"
                            class="mt-4 hidden flex-col gap-2">
                            <span class="sr-only">{{ __('server.loading_proxy_configuration') }}</span>
                            <x-skeleton class="h-2.5 w-56 rounded-full" />
                            <x-skeleton class="h-96 w-full rounded-lg" />
                        </div>

                        @if ($proxySettings)
                            <div class="relative mt-4" wire:loading.class="pointer-events-none opacity-50"
                                wire:target="submit,resetProxyConfiguration" aria-live="polite">
                                <div wire:loading.flex wire:target="submit,resetProxyConfiguration"
                                    class="absolute inset-0 z-20 hidden items-center justify-center rounded-lg bg-white/75 backdrop-blur-[1px] dark:bg-black/55">
                                    <div
                                        class="flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-medium text-neutral-700 shadow-sm ring-1 ring-neutral-200 dark:bg-coolgray-100 dark:text-fg dark:ring-white/10">
                                        <x-loading />
                                        {{ __('server.updating_proxy_configuration') }}
                                    </div>
                                </div>
                                <x-forms.textarea canGate="update" :canResource="$server" useMonacoEditor
                                    monacoEditorLanguage="yaml"
                                    :label="__('server.configuration_file_path', ['path' => $this->configurationFilePath])"
                                    name="proxySettings" id="proxySettings" rows="30" />
                            </div>
                        @endif
                    </x-application.settings-section>
                @endif
                </fieldset>
            </form>
        @elseif($selectedProxy === 'NONE')
            <x-application.settings-section :title="__('server.custom_proxy')"
                :helper="__('server.coolify_will_not_manage_a_reverse')">
                <x-slot:actions>
                    @can('update', $server)
                        <x-forms.button wire:click.prevent="changeProxy">{{ __('server.switch_proxy_2') }}</x-forms.button>
                    @endcan
                </x-slot:actions>
                <x-callout type="info" :title="__('server.custom_proxy_selected')">
                    {{ __('server.configure_and_operate_the_proxy_outside') }}
                </x-callout>
            </x-application.settings-section>
        @else
            <x-application.settings-section :title="__('server.proxy_configuration_2')"
                :helper="__('server.choose_the_reverse_proxy_implementation_for')">
                @can('update', $server)
                    <div class="grid gap-3 lg:grid-cols-3">
                        @foreach ([
                            ['value' => 'NONE', 'title' => __('common.custom'), 'description' => __('server.manage_the_proxy_outside_coolify')],
                            ['value' => 'TRAEFIK', 'title' => 'Traefik', 'description' => __('server.use_the_default_coolify_proxy')],
                            ['value' => 'CADDY', 'title' => 'Caddy', 'description' => __('server.use_the_coolify_caddy_integration')],
                        ] as $proxyOption)
                            <button type="button" wire:click="selectProxy('{{ $proxyOption['value'] }}')"
                                class="rounded-lg p-4 text-left ring-1 ring-neutral-200 transition-colors hover:bg-neutral-50 dark:ring-white/[0.08] dark:hover:bg-white/[0.04]">
                                <p class="text-sm font-medium text-neutral-950 dark:text-fg">
                                    {{ $proxyOption['title'] }}
                                </p>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                    {{ $proxyOption['description'] }}
                                </p>
                            </button>
                        @endforeach
                    </div>
                @else
                    <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                        {{ __('server.you_do_not_have_permission_to_select') }}
                    </x-callout>
                @endcan
            </x-application.settings-section>
        @endif
    @else
        <x-application.settings-section :title="__('server.proxy_configuration_2')"
            :helper="__('server.choose_the_reverse_proxy_implementation_for')">
            @can('update', $server)
                <div class="grid gap-3 lg:grid-cols-3">
                    @foreach ([
                        ['value' => 'NONE', 'title' => __('common.custom'), 'description' => __('server.manage_the_proxy_outside_coolify')],
                        ['value' => 'TRAEFIK', 'title' => 'Traefik', 'description' => __('server.use_the_default_coolify_proxy')],
                        ['value' => 'CADDY', 'title' => 'Caddy', 'description' => __('server.use_the_coolify_caddy_integration')],
                    ] as $proxyOption)
                        <button type="button" wire:click="selectProxy('{{ $proxyOption['value'] }}')"
                            class="rounded-lg p-4 text-left ring-1 ring-neutral-200 transition-colors hover:bg-neutral-50 dark:ring-white/[0.08] dark:hover:bg-white/[0.04]">
                            <p class="text-sm font-medium text-neutral-950 dark:text-fg">{{ $proxyOption['title'] }}</p>
                            <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                {{ $proxyOption['description'] }}
                            </p>
                        </button>
                    @endforeach
                </div>
            @endcan
        </x-application.settings-section>
    @endif
</div>
