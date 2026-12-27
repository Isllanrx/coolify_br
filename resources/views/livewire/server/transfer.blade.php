<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('server.transfer') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="transfer" />

        <div class="application-settings-form flex w-full flex-col gap-6">
            @if ($this->isLocalhost)
                <x-application.settings-section id="server-transfer-section" :title="__('server.transfer_server')"
                    :helper="__('server.move_this_server_s_control_plane')">
                    <x-callout type="warning" :title="__('server.localhost_cannot_be_transferred')">
                        {{ __('server.the_coolify_host_localhost_cannot_be') }}
                    </x-callout>
                </x-application.settings-section>
            @else
                <x-application.settings-section id="server-transfer-section" :title="__('server.transfer_server')"
                    :helper="__('server.move_this_server_s_control_plane')">
                    <x-slot:actions>
                        <x-experimental-badge />
                        @php
                            $exportTooltip = $exportId ? "Export ID: {$exportId}" : null;
                        @endphp
                        @if (data_get($this->migration, 'status') === 'running')
                            <x-status-badge :label="__('server.transferring')" type="warning" :data-tooltip="$exportTooltip" />
                        @elseif ($server->isTransferredAway())
                            <x-status-badge :label="__('server.transferred_away')" type="warning" :data-tooltip="$exportTooltip" />
                        @else
                            <x-status-badge :label="__('server.managed_here')" type="success" :data-tooltip="$exportTooltip" />
                        @endif
                    </x-slot:actions>

                    <div class="flex flex-col gap-4">
                        @if (! $server->isTransferredAway() && ($markerConflict = data_get($server->server_metadata, 'transfer.owner_marker_conflict')))
                            <x-callout type="warning" :title="__('server.another_instance_may_claim_this_server')" data-testid="owner-marker-conflict">
                                {{ __('server.the_owner_file_on_the_server', ['instance' => data_get($markerConflict, 'instance_url') ?: __('server.an_unknown_instance')]) }}
                            </x-callout>
                        @endif
                        @if ($server->isTransferredAway())
                            <div>
                                <h3 class="text-sm font-semibold text-neutral-950 dark:text-fg">{{ __('server.transfer_back') }}</h3>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                    {{ __('server.undo_the_transfer_the_instance_that') }}
                                </p>
                            </div>
                            <div class="flex flex-col gap-3 md:max-w-xl">
                                <x-forms.input id="managerUrl" :label="__('server.instance_that_manages_the_server_now')" required
                                    placeholder="https://coolify.example.com"
                                    :helper="__('server.the_coolify_instance_that_this_server')" />
                                <x-forms.input id="managerToken" type="password" :label="__('server.api_token_of_that_instance')" required
                                    :placeholder="__('server.paste_token_from_that_instance')" autocomplete="off"
                                    :helper="__('server.a_token_with_root_or_with')" />
                                <x-forms.input id="thisInstanceUrl" :label="__('server.url_of_this_instance')" required
                                    :helper="__('server.the_url_at_which_the_other')" />
                            </div>
                            <div>
                                @php
                                    // A static string: x-text shows the typed host as text, also after the modal was rendered.
                                    $transferBackWarning = __('server.this_instance_sends_a_new_api', ['host' => '<strong data-testid="transfer-back-host" x-text="(() => { try { return new URL($wire.managerUrl).host } catch (e) { return '.Js::from(__('server.an_invalid_url')).' } })()"></strong>']);
                                @endphp
                                <x-modal-confirmation :title="__('server.transfer_this_server_back')" submitAction="transferBack"
                                    :confirmWithText="false" :confirmWithPassword="false" :step2ButtonText="__('server.transfer_back')"
                                    :warningMessage="$transferBackWarning"
                                    :actions="[
                                        __('server.the_other_instance_checks_the_server'),
                                        __('server.the_other_instance_transfers_the_server'),
                                        __('server.this_archive_is_replaced_by_the'),
                                    ]">
                                    <x-slot:trigger>
                                        <x-forms.button canGate="update" :canResource="$server" wire:loading.attr="disabled"
                                            wire:target="transferBack">
                                            <span wire:loading.remove wire:target="transferBack">{{ __('server.transfer_back') }}</span>
                                            <span wire:loading wire:target="transferBack">{{ __('server.running_checks') }}</span>
                                        </x-forms.button>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            </div>
                            @if ($transferBackAt = data_get($server->server_metadata, 'transfer.transfer_back.requested_at'))
                                <x-callout type="info" :title="__('server.transfer_back_started')">
                                    {{ __('server.from_started_the_transfer_back_at', ['from' => data_get($server->server_metadata, 'transfer.transfer_back.from'), 'time' => \Illuminate\Support\Carbon::parse($transferBackAt)->format('H:i')]) }}
                                </x-callout>
                            @endif
                        @else
                        <div>
                            <h3 class="text-sm font-semibold text-neutral-950 dark:text-fg">{{ __('server.transfer_to_another_instance') }}
                            </h3>
                            <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                {{ __('server.enter_the_target_coolify_url_and') }}
                            </p>
                        </div>
                        <div class="flex flex-col gap-3 md:max-w-xl">
                            <x-forms.input id="targetUrl" :label="__('server.target_instance_url')" required
                                placeholder="https://coolify.example.com"
                                :helper="__('server.base_url_of_the_other_coolify')" />
                            <x-forms.input id="targetToken" type="password" :label="__('server.target_api_token')" required
                                :placeholder="__('server.paste_token_from_target_instance')" autocomplete="off"
                                :helper="__('server.create_a_token_on_the_target')" />
                        </div>
                        <div>
                            <x-modal-confirmation :title="__('server.transfer_this_server')" submitAction="migrateServer"
                                :confirmWithText="false" :confirmWithPassword="false" :step2ButtonText="__('server.transfer_server')"
                                :warningMessage="__('server.all_secrets_of_this_server_and')"
                                :actions="[
                                    __('server.coolify_first_checks_this_server_the'),
                                    __('server.the_server_will_be_transferred_to'),
                                    __('server.automations_for_this_server_will_be'),
                                ]">
                                <x-slot:trigger>
                                    <x-forms.button canGate="transfer" :canResource="$server" wire:loading.attr="disabled"
                                        wire:target="migrateServer">
                                        <span wire:loading.remove wire:target="migrateServer">{{ __('server.transfer_server') }}</span>
                                        <span wire:loading wire:target="migrateServer">{{ __('server.running_checks') }}</span>
                                    </x-forms.button>
                                </x-slot:trigger>
                            </x-modal-confirmation>
                        </div>
                        @endif
                        @php $migration = $this->migration; @endphp
                        @if (data_get($migration, 'status') === 'running')
                            <div wire:poll.5s="refreshMigration">
                                <x-callout type="info" :title="__('server.transfer_in_progress')">
                                    {{ __('server.the_server_is_being_transferred_to') }} {{ data_get($migration, 'target_url') }}. You can
                                    leave this page; the transfer continues in the background.
                                </x-callout>
                            </div>
                        @elseif (data_get($migration, 'status') === 'failed')
                            <x-callout type="danger"
                                :title="data_get($migration, 'phase') === 'checks' ? 'A check failed. The transfer did not start.' : __('server.transfer_failed')">
                                @if (count((array) data_get($migration, 'log', [])) > 0)
                                    {{ __('server.see_the_transfer_log_below_for') }}
                                @else
                                    {{ data_get($migration, 'error') }}
                                @endif
                            </x-callout>
                        @elseif (data_get($migration, 'status') === 'unknown')
                            <x-callout type="warning" :title="__('server.transfer_result_unknown')">
                                {!! __('server.the_transfer_stopped_before_this_instance', ['url' => e(data_get($migration, 'target_url')), 'command' => '<code>POST /api/v1/servers/'.e($server->uuid).'/transfer/complete</code>']) !!}
                            </x-callout>
                        @elseif (data_get($migration, 'status') === 'succeeded')
                            <x-callout type="success" :title="__('server.transfer_finished')">
                                {{ data_get($migration, 'target_url') }} {{ __('server.now_manages_this_server_automations_are') }}
                            </x-callout>
                            @php $checklist = $this->postTransferChecklist; @endphp
                            @if (count($checklist) > 0 || data_get($migration, 'target_server_url'))
                                <div data-testid="post-transfer-checklist">
                                    <h3 class="text-sm font-semibold text-neutral-950 dark:text-fg">{{ __('server.finish_the_transfer_on_the_target') }}</h3>
                                    <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                                        {{ __('server.the_target_shows_these_steps_on') }}
                                        @if ($targetServerUrl = $this->targetServerUrl)
                                            <a href="{{ $targetServerUrl }}" target="_blank" rel="noopener noreferrer"
                                                class="underline">{{ __('server.open_the_server_on_the_target') }}</a>.
                                        @endif
                                    </p>
                                    @if (count($checklist) > 0)
                                        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-5 text-neutral-600 dark:text-fg-dim">
                                            @foreach ($checklist as $step)
                                                <li wire:key="post-transfer-step-{{ hash('xxh128', $step) }}">{{ $step }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif
                        @endif
                        @if (count((array) data_get($migration, 'log', [])) > 0)
                            <div>
                                <h3 class="text-sm font-semibold text-neutral-950 dark:text-fg">{{ __('server.transfer_log') }}</h3>
                                <ol class="mt-2 flex flex-col gap-1 rounded-lg border border-neutral-200 bg-neutral-50 p-3 font-mono text-xs dark:border-coolgray-300 dark:bg-coolgray-100"
                                    data-testid="transfer-log">
                                    @foreach ((array) data_get($migration, 'log', []) as $entry)
                                        <li wire:key="transfer-log-{{ $loop->index }}-{{ data_get($entry, 'at') }}" @class([
                                            'flex gap-3',
                                            'text-success' => data_get($entry, 'level') === 'success',
                                            'text-error' => data_get($entry, 'level') === 'error',
                                            'text-warning' => data_get($entry, 'level') === 'warning',
                                            'text-neutral-600 dark:text-fg-dim' => data_get($entry, 'level') === 'info',
                                        ])>
                                            <span class="shrink-0 text-neutral-400">{{ \Illuminate\Support\Carbon::parse(data_get($entry, 'at'))->format('H:i:s') }}</span>
                                            <span class="break-words">{{ data_get($entry, 'message') }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        @if (count($lastWarnings) > 0)
                            <x-callout type="warning" :title="__('server.warnings')">
                                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                                    @foreach ($lastWarnings as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                </ul>
                            </x-callout>
                        @endif
                    </div>
                </x-application.settings-section>

            @endif
        </div>
    </div>
</div>
