@php
    $sentinelUnavailableReason = $server->sentinelUnavailableReason();
    $sentinelStatusLabel = $sentinelUnavailableReason ? 'Unavailable' : match ($sentinelStatus) {
        'restarting' => __('server.restarting'),
        'waiting' => __('server.waiting_for_first_report'),
        'in_sync' => __('server.in_sync'),
        default => __('server.out_of_sync'),
    };
    $sentinelStatusType = $sentinelUnavailableReason ? 'neutral' : match ($sentinelStatus) {
        'in_sync' => 'success',
        'out_of_sync' => 'warning',
        default => 'neutral',
    };
@endphp

<div class="application-settings-form flex w-full flex-col gap-6" wire:poll.10s="refreshSentinelStatus">
    <form wire:submit.prevent="submit" class="contents">
        {{-- Scope dirty tracking to savable form fields only. Without wire:target,
             Livewire compares the entire component snapshot — so dev-only x-init
             `$wire.set('sentinelCustomDockerImage', …)` (and similar) briefly
             flashes this bar on every page open. --}}
        <x-unsaved-bar action="submit"
            targets="sentinelCustomUrl,sentinelToken" />

        <x-application.settings-section id="server-sentinel-overview-section" :title="__('server.sentinel')"
            :helper="__('server.monitor_server_and_container_health_while')">
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <x-status-badge :status="$sentinelStatusLabel" :type="$sentinelStatusType" />
                    @unless ($sentinelUnavailableReason)
                        <x-forms.button wire:click="restartSentinel" canGate="update"
                            :canResource="$server">
                            <x-reicon name="refresh" class="size-3.5" />
                            {{ $sentinelStatus === 'in_sync' ? __('common.restart') : __('server.sync') }}
                        </x-forms.button>
                    @endunless
                </div>
            </x-slot:actions>

            @if ($sentinelUnavailableReason)
                <p class="text-sm text-neutral-500 dark:text-fg-dim">{{ $sentinelUnavailableReason }}</p>
            @elseif ($sentinelStatus === 'out_of_sync')
                <x-callout type="warning" :title="__('server.sentinel_is_out_of_sync')">
                    <div class="space-y-3">
                        <p>{{ __('server.sentinel_has_not_reported_within_the') }}</p>
                        @if ($sentinelPushProblem = $server->sentinelPushProblem())
                            <p><span class="font-medium">{{ __('common.last_error') }}</span> <code class="break-all">{{ $sentinelPushProblem }}</code></p>
                        @endif
                        <ul class="list-disc space-y-1 pl-4">
                            <li>{!! __('server.confirm_that_the_name_container_is', ['name' => '<code>coolify-sentinel</code>']) !!}</li>
                            <li>
                                {!! __('server.link_and_review_recent_connection_or', ['link' => '<a class="font-medium underline underline-offset-2" href="'.e(route('server.sentinel.logs', ['server_uuid' => $server->uuid])).'" wire:navigate>'.e(__('server.open_sentinel_logs')).'</a>']) !!}
                            </li>
                            <li>{{ __('server.confirm_that_the_coolify_url_and') }}</li>
                        </ul>

                        @if ($server->isLocalhost())
                            <p>{{ __('server.sync_sentinel_to_recreate_it_on') }}</p>
                        @else
                            <div class="space-y-2">
                                <p>{{ __('server.the_remote_server_needs_outbound_access') }}</p>
                                @if (filled($sentinelCustomUrl))
                                    <p>
                                        {!! __('server.from_the_remote_server_test_command', ['command' => '<code class="break-all">curl -fsS '.e(escapeshellarg(rtrim($sentinelCustomUrl, '/') . '/api/health')).'</code>']) !!}
                                    </p>
                                @else
                                    <p>{{ __('server.set_a_reachable_coolify_url_before') }}</p>
                                @endif
                                <p>{{ __('server.check_dns_tls_certificates_outbound_firewall') }}</p>
                            </div>
                        @endif
                    </div>
                </x-callout>
            @elseif ($sentinelStatus === 'in_sync')
                <p class="text-sm text-neutral-500 dark:text-fg-dim">
                    {{ __('server.sentinel_is_connected_and_reporting_server') }}
                </p>
            @elseif ($sentinelStatus === 'restarting')
                <p class="text-sm text-neutral-500 dark:text-fg-dim">{{ __('server.sentinel_is_restarting') }}</p>
            @else
                <p class="text-sm text-neutral-500 dark:text-fg-dim">{{ __('server.sentinel_started_and_is_waiting_for') }}</p>
            @endif
        </x-application.settings-section>

        @unless ($sentinelUnavailableReason)
            <x-application.settings-section id="server-sentinel-connection-section" :title="__('common.connection')"
                :helper="__('server.configure_how_sentinel_authenticates_with_and')">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        @can('manageSentinel', $server)
                            <x-modal-confirmation :title="__('server.restore_default_sentinel_configuration')"
                                :buttonTitle="__('server.restore_defaults')" submitAction="restoreDefaultConfiguration"
                                :actions="[
                                    __('server.restore_the_generated_coolify_url_and'),
                                    __('server.clear_debug_logging_and_the_development'),
                                    __('server.the_sentinel_token_and_metrics_setting'),
                                    __('server.restart_sentinel_to_apply_the_restored'),
                                ]" :warningMessage="__('server.your_custom_sentinel_configuration_will_be')"
                                :confirmWithText="false" :confirmWithPassword="false"
                                :step2ButtonText="__('server.restore_defaults')" />
                        @endcan
                        <x-forms.button canGate="update" :canResource="$server"
                            wire:click="regenerateSentinelToken">
                            {{ __('server.regenerate_token') }}
                        </x-forms.button>
                    </div>
                </x-slot:actions>
                <div class="flex flex-col gap-4">
                    @if ($this->isPushUrlInsecure())
                        <x-callout type="warning" :title="__('server.sentinel_reports_over_plain_http')">
                            {{ __('server.sentinel_sends_its_token_with_every') }}
                        </x-callout>
                    @endif
                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-forms.input canGate="update" :canResource="$server" id="sentinelCustomUrl"
                            required :label="__('server.coolify_url')"
                            :helper="__('server.public_url_used_by_sentinel_to')" />
                        <x-forms.input canGate="update" :canResource="$server" type="password"
                            id="sentinelToken" :label="__('server.sentinel_token')" required
                            :helper="__('server.authentication_token_used_by_sentinel')" />
                    </div>
                </div>
            </x-application.settings-section>

            @if (isDev())
                <x-application.settings-section id="server-sentinel-development-section"
                    :title="__('server.development_overrides')"
                    :helper="__('server.local_testing_controls_that_are_unavailable')">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-forms.listbox id="isSentinelDebugEnabled" :label="__('server.debug_logging')"
                            onChange="instantSave" :options="[
                                ['value' => false, 'label' => __('server.standard_logging')],
                                ['value' => true, 'label' => __('server.enable_debug_logging')],
                            ]" />
                        <div x-data="{
                            customImage: localStorage.getItem('sentinel_custom_docker_image_{{ $server->uuid }}') || '',
                            async applyCustomImage() {
                                localStorage.setItem('sentinel_custom_docker_image_{{ $server->uuid }}', this.customImage);
                                await $wire.set('sentinelCustomDockerImage', this.customImage || null);
                                await $wire.restartSentinel();
                            }
                        }"
                            @sentinel-defaults-restored.window="localStorage.removeItem('sentinel_custom_docker_image_{{ $server->uuid }}'); customImage = ''"
                            {{-- Only hydrate Livewire when a real override exists. Unconditional
                                 $wire.set('', null→'') on every open marks the component dirty and
                                 flashes the unsaved bar until the round-trip completes. --}}
                            x-init="if (customImage) { $wire.set('sentinelCustomDockerImage', customImage) }">
                            <div class="flex items-end gap-2">
                                <div class="min-w-0 flex-1">
                                    <x-forms.input canGate="update" :canResource="$server" x-model="customImage"
                                        :placeholder="__('server.sentinel_latest')" :label="__('server.custom_docker_image')"
                                        :helper="__('server.leave_empty_to_use_the_default')" />
                                </div>
                                <x-forms.button canGate="update" :canResource="$server"
                                    x-on:click="applyCustomImage()">
                                    {{ __('server.apply_and_restart') }}
                                </x-forms.button>
                            </div>
                        </div>
                    </div>
                </x-application.settings-section>
            @endif
        @endunless
    </form>
</div>
