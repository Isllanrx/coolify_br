<div class="application-settings-form w-full">
    <x-application.settings-section id="server-terminal-access-section" :title="__('server.terminal_access')"
        :helper="__('server.control_dashboard_terminal_access_for_this')">
        <x-slot:badges>
            <x-status-badge :status="$isTerminalEnabled ? 'Enabled' : 'Disabled'" :type="$isTerminalEnabled ? 'success' : 'neutral'" />
        </x-slot:badges>
        <x-slot:actions>
            @can('update', $server)
                <div wire:key="terminal-access-change-{{ $isTerminalEnabled }}">
                    <x-modal-confirmation :title="__('server.confirm_terminal_access_change')"
                        temporaryDisableTwoStepConfirmation
                        :buttonTitle="$isTerminalEnabled ? __('server.disable_terminal_2') : __('server.enable_terminal_2')"
                        submitAction="toggleTerminal" :actions="[
                            $isTerminalEnabled
                                ? __('server.disable_terminal_access_for_this_server')
                                : __('server.enable_terminal_access_for_this_server'),
                            __('server.the_change_takes_effect_immediately_for'),
                        ]" confirmationText="{{ $server->name }}"
                        :shortConfirmationLabel="__('common.server_name')"
                        step3ButtonText="{{ $isTerminalEnabled ? __('server.disable_terminal') : __('server.enable_terminal') }}"
                        :isHighlightedButton="!$isTerminalEnabled" />
                </div>
            @endcan
        </x-slot:actions>

        <div class="flex items-start gap-3">
            <div
                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 dark:bg-white/[0.06] dark:text-fg-dim">
                <x-reicon name="browser-terminal" class="size-4" />
            </div>
            <div>
                <p class="text-sm font-medium text-neutral-950 dark:text-fg">
                    {{ $isTerminalEnabled ? 'Dashboard terminal is available' : 'Dashboard terminal is blocked' }}
                </p>
                <p class="mt-1 max-w-xl text-xs leading-5 text-neutral-500 dark:text-fg-dim">
                    {{ __('server.this_setting_applies_to_every_user') }}
                </p>
            </div>
        </div>
    </x-application.settings-section>
</div>
