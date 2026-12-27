<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > Patching | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <x-process-dialog @startupdate.window="processDialogOpen = true" closeWithX size="xl">
        <x-slot:title>{{ __('server.package_update_logs') }}</x-slot:title>
        <x-slot:content>
            <div class="flex h-full min-h-0 flex-col">
                <livewire:activity-monitor fullHeight />
            </div>
        </x-slot:content>
    </x-process-dialog>

    @php
        $totalUpdates = count($updates);
        $heldUpdates = collect(data_get($result, 'held_updates', []))->sortBy('package')->values()->all();
        $packageManager = data_get($result, 'package_manager');
        $checkedAt = $server->settings->patch_checked_at;
        $fullUpgradeOnly = in_array($packageManager, \App\Actions\Server\CheckUpdates::FULL_UPGRADE_ONLY, true);
        $securityUpdates = data_get($result, 'security_updates');
        $rebootRequired = data_get($result, 'reboot_required') === true;
        $riskyUpdates = collect($updates)->filter(fn ($update) => filled(data_get($update, 'risk')))->count();
    @endphp


    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="security" activeSubMenu="patches" />

    <div class="application-settings-form flex w-full min-w-0 flex-col gap-6">
        @if (! $server->isFunctional())
            <x-empty size="sm" icon-name="shield-alert" :title="'Coolify cannot reach '.$server->name.'.'"
                :description="__('server.patching_runs_commands_on_the_server')" />
        @else
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />

            <x-application.settings-section id="server-patching-overview-section" :title="__('common.server_patching')"
                :helper="__('server.discover_and_apply_operating_system_package')">
                <x-slot:badges>
                    @if ($checking)
                        <x-status-badge status="Checking…" type="neutral" spinning />
                    @elseif ($error)
                        <x-status-badge status="Check failed" type="error" />
                    @elseif ($checkedAt)
                        @if ($totalUpdates === 0)
                            <x-status-badge :status="__('common.up_to_date')" type="success" />
                        @elseif ($securityUpdates > 0)
                            <x-status-badge :status="$securityUpdates . ' ' . Str::plural('security update', $securityUpdates)" type="error" />
                        @else
                            <x-status-badge :status="$totalUpdates . ' ' . Str::plural('update', $totalUpdates)" type="warning" />
                        @endif
                        @if ($rebootRequired)
                            <x-status-badge status="Reboot required" type="warning" />
                        @endif
                    @else
                        <x-status-badge status="Not checked yet" type="neutral" />
                    @endif
                </x-slot:badges>
                <x-slot:actions>
                    <x-experimental-badge />
                    @can('update', $server)
                        <x-split-action id="server-patching-actions" anchored>
                            <x-slot:main @click="open = ! open" aria-haspopup="menu">
                                {{ __('common.actions') }}
                            </x-slot:main>
                            <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                @click="open = false" wire:click="checkForUpdates" @disabled($checking)>
                                <x-reicon name="refresh" class="size-3.5 opacity-70" />
                                {{ __('server.check_for_updates') }}
                            </button>
                            @if (\App\Actions\Server\RemoveUnusedPackages::supports($packageManager))
                                <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                    @click="open = false; document.getElementById('server-patching-remove-unused-trigger')?.click()">
                                    <x-reicon name="trash" class="size-3.5 opacity-70" />
                                    {{ __('server.remove_unused_packages') }}
                                </button>
                            @endif
                            @if ($rebootRequired)
                                <button type="button" class="listbox-option justify-start! gap-2.5! text-red-500!" role="menuitem"
                                    @click="open = false; document.getElementById('server-patching-reboot-trigger')?.click()">
                                    <x-reicon name="restart" class="size-3.5 opacity-70" />
                                    {{ __('server.reboot_server') }}
                                </button>
                            @endif
                            @if (isDev())
                                <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                                    @click="open = false" wire:click="sendTestEmail">
                                    <x-reicon name="mail" class="size-3.5 opacity-70" />
                                    {{ __('server.send_test_email') }}
                                </button>
                            @endif
                        </x-split-action>
                        <div class="hidden" aria-hidden="true">
                            <x-server.remove-unused-packages-button :packageManager="$packageManager"
                                triggerId="server-patching-remove-unused-trigger" />
                            @if ($rebootRequired)
                                <x-modal-confirmation :title="__('server.reboot_server_2')" :buttonTitle="__('server.reboot_server')"
                                    submitAction="rebootServer"
                                    warningMessage="The containers on this server stop until the server is back." :actions="[
                                        __('server.the_server_reboots_in_a_few'),
                                        __('server.all_containers_on_this_server_stop'),
                                        __('server.the_server_is_not_reachable_for'),
                                    ]"
                                    confirmationText="{{ $server->name }}"
                                    :confirmationLabel="__('server.enter_the_server_name_to_confirm')"
                                    :shortConfirmationLabel="__('common.server_name_2')" :confirmWithPassword="false"
                                    step2ButtonText="Reboot server">
                                    <x-slot:trigger>
                                        <button id="server-patching-reboot-trigger" type="button">{{ __('server.reboot_server') }}</button>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            @endif
                        </div>
                    @endcan
                </x-slot:actions>

                <div class="flex flex-col gap-4">

                    <div class="flex flex-wrap items-center gap-2 text-sm text-neutral-600 dark:text-fg-dim">
                        <span>
                            {{ __('server.last_checked') }}
                            @if ($checkedAt)
                                <span title="{{ $checkedAt->toDateTimeString() }}">{{ $checkedAt->diffForHumans() }}</span>
                            @else
                                {{ __('server.never') }}
                            @endif
                        </span>
                    </div>

                    @if (filled($newerRelease = data_get($result, 'newer_release')))
                        <x-callout type="info" title="Amazon Linux {{ $newerRelease }} is available">
                            Amazon Linux keeps the server on its installed release, so the updates on this page and the
                            automatic security updates come only from that release. Newer fixes come with a new
                            release. To upgrade, run <code>dnf upgrade --releasever={{ $newerRelease }}</code> on the
                            server, after you read the
                            <a class="underline" target="_blank" rel="noopener noreferrer"
                                href="https://docs.aws.amazon.com/linux/al2023/release-notes/relnotes-{{ $newerRelease }}.html">{{ __('server.release_notes') }}</a>.
                        </x-callout>
                    @endif

                    @php
                        $autoUpdatesSupported = \App\Actions\Server\ConfigureAutomaticSecurityUpdates::supportFor($packageManager);
                    @endphp
                    <div @class(['grid gap-4', 'lg:grid-cols-3' => $autoUpdatesSupported])>
                        <x-forms.input canGate="update" :canResource="$server" id="patchCheckFrequency"
                            :label="__('common.check_frequency')" :placeholder="__('server.weekly_default_on_sunday')"
                            :helper="__('server.cron_expression_or_preset_such_as')" />
                        @if ($autoUpdatesSupported)
                            <div class="w-full">
                            <div class="mb-1.5 flex h-4 w-full items-center gap-1.5">
                                <label class="mb-0! flex items-center gap-1 text-sm font-medium leading-4">{{ __('server.automatic_security_updates') }}</label>
                                <x-helper :helper="($packageManager === 'apt' ? __('server.uses_unattended_upgrades_for_the_security') : __('server.uses_dnf_automatic_with_upgrade_type')).' '.__('server.turning_it_off_removes_the_coolify')" />
                            </div>
                            <div class="input flex items-center justify-between gap-2 pr-1!">
                                <span class="flex min-w-0 items-center gap-2 truncate text-neutral-700 dark:text-fg-dim">
                                    <span @class(['size-1.5 shrink-0 rounded-full', 'bg-emerald-500' => $autoSecurityUpdates, 'bg-neutral-400 dark:bg-neutral-500' => ! $autoSecurityUpdates])></span>
                                    {{ $autoSecurityUpdates ? __('server.on_every_day') : __('common.off') }}
                                </span>
                                @can('update', $server)
                                    <div class="flex shrink-0" wire:key="auto-security-updates-{{ $autoSecurityUpdates ? 'on' : 'off' }}">
                                        @if ($autoSecurityUpdates)
                                            <x-modal-confirmation :title="__('server.turn_off_automatic_security_updates')"
                                                submitAction="toggleAutomaticSecurityUpdates"
                                                :warningMessage="__('server.security_fixes_are_then_not_installed')"
                                                temporaryDisableTwoStepConfirmation :confirmWithText="false"
                                                :confirmWithPassword="false" :actions="[
                                                    __('server.coolify_removes_its_configuration_from_the'),
                                                    __('server.the_server_uses_the_default_of'),
                                                ]"
                                                :step2ButtonText="__('server.turn_off')">
                                                <x-slot:trigger>
                                                    <button type="button"
                                                        class="h-6 shrink-0 rounded-md border border-neutral-200 bg-white px-2 text-[12px] font-medium text-neutral-800 hover:bg-neutral-50 dark:border-white/[0.1] dark:bg-white/[0.06] dark:text-fg dark:hover:bg-white/[0.1]">
                                                        {{ __('server.turn_off') }}
                                                    </button>
                                                </x-slot:trigger>
                                            </x-modal-confirmation>
                                        @else
                                            <x-modal-confirmation :title="__('server.turn_on_automatic_security_updates')"
                                                :warningMessage="__('server.updates_run_without_you_your_resources')"
                                                submitAction="toggleAutomaticSecurityUpdates"
                                                temporaryDisableTwoStepConfirmation :confirmWithText="false"
                                                :confirmWithPassword="false" :actions="[
                                                    __('server.every_day_at_the_time_in'),
                                                    __('server.if_docker_comes_from_the_operating'),
                                                    __('server.services_that_use_an_updated_library'),
                                                    __('server.a_new_kernel_is_installed_but'),
                                                ]"
                                                :step2ButtonText="__('common.turn_on')">
                                                <x-slot:trigger>
                                                    <button type="button" isHighlighted
                                                        class="h-6 shrink-0 rounded-md border px-2 text-[12px] font-medium">
                                                        {{ __('common.turn_on') }}
                                                    </button>
                                                </x-slot:trigger>
                                            </x-modal-confirmation>
                                        @endif
                                    </div>
                                @endcan
                            </div>
                            @php
                                $lastAutoRun = $autoSecurityUpdates ? $server->settings->auto_security_updates_last_run : null;
                            @endphp
                            @if (filled(data_get($lastAutoRun, 'started_at')))
                                <p class="mt-1.5 text-[12px] text-neutral-500 dark:text-fg-dim">
                                    {{ __('server.last_run_last_auto_run_server', ['last_auto_run' => $lastAutoRun['started_at']]) }}
                                    @if ($lastAutoRun['failed'])
                                        <span class="text-red-600 dark:text-red-400">failed</span>
                                    @elseif ($lastAutoRun['packages'] !== [])
                                        {{ count($lastAutoRun['packages']) }} {{ Str::plural('package', count($lastAutoRun['packages'])) }} updated
                                    @else
                                        no updates needed
                                    @endif
                                </p>
                            @endif
                        </div>
                        <x-forms.input canGate="update" :canResource="$server" id="autoSecurityUpdatesTime"
                                :label="__('server.maintenance_window')" placeholder="03:00"
                                :helper="__('server.daily_start_time_24_hour_hh')" />
                        @endif
                    </div>

                    @if ($autoUpdatesSupported)
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center gap-2">
                                <x-forms.button type="button" wire:click="loadAutomaticUpdatesLog">
                                    {{ $automaticUpdatesLog === null ? 'Show update log' : 'Reload update log' }}
                                </x-forms.button>
                                <x-helper :helper="__('server.shows_the_last_and_the_next')" />
                            </div>
                            @if ($automaticUpdatesLog !== null)
                                <pre class="max-h-96 overflow-auto rounded-lg bg-white p-4 font-mono text-xs leading-5 text-neutral-700 ring-1 ring-neutral-200 dark:bg-neutral-950 dark:text-neutral-300 dark:ring-white/[0.08]">{{ $automaticUpdatesLog }}</pre>
                            @endif
                        </div>
                    @endif

                    <x-callout type="info" :title="__('server.supported_package_managers')">
                        {{ __('server.automated_package_discovery_currently_supports_apk') }}@if ($packageManager && ! $autoUpdatesSupported); this server uses {{ $packageManager }}@endif.
                        Status notifications can be managed from
                        <a class="font-medium underline" href="{{ route('notifications.email') }}"
                            {{ wireNavigate() }}>{{ __('server.notification_settings') }}</a>.
                    </x-callout>
                </div>
            </x-application.settings-section>
        </form>

        @if ($checking)
            <div wire:poll.10s="loadResult">
                <x-application.settings-section :title="__('server.checking_for_updates')"
                    :helper="__('server.package_discovery_runs_in_the_background')">
                    <div class="flex items-center gap-3 py-4 text-sm text-neutral-600 dark:text-fg-dim">
                        <x-loading />
                        {{ __('server.inspecting_installed_packages') }}
                    </div>
                </x-application.settings-section>
            </div>
        @elseif ($error)
            <x-application.settings-section id="server-package-updates-section" :title="__('server.package_updates')"
                :helper="__('server.available_operating_system_updates_for_this')">
                <x-callout type="danger" :title="__('server.could_not_check_for_updates')">
                    {{ $error }}
                </x-callout>
            </x-application.settings-section>
        @elseif ($checkedAt && $totalUpdates === 0)
            <x-application.settings-section id="server-package-updates-section" :title="__('server.package_updates')"
                :helper="__('server.available_operating_system_updates_for_this')">
                <x-slot:badges>
                    <x-status-badge status="Up to date" type="success" />
                </x-slot:badges>
                <x-empty size="sm" :title="__('server.server_is_up_to_date')"
                    :description="__('server.no_package_updates_are_currently_available')" icon-name="check-circle" />
            </x-application.settings-section>
        @elseif ($totalUpdates > 0)
            <x-application.settings-section id="server-package-updates-section" :title="__('server.package_updates')"
                helper="{{ $totalUpdates }} {{ Str::plural('update', $totalUpdates) }} available{{ $securityUpdates !== null ? ', ' . $securityUpdates . ' of them security ' . Str::plural('update', $securityUpdates) : '' }}."
                flush>
                <x-slot:badges>
                    <x-status-badge :status="$totalUpdates . ' ' . Str::plural('update', $totalUpdates)" :type="$securityUpdates > 0 ? 'error' : 'warning'" />
                </x-slot:badges>
                <x-slot:actions>
                    <div class="w-56">
                        <x-table.search :placeholder="__('common.search_packages')" loading-target="search" maxlength="100"
                            wire:model.live.debounce.300ms="search" />
                    </div>
                    @can('update', $server)
                        @if ($selectedPackages !== [])
                            @php
                                $selectedRisky = collect($updates)->whereIn('package', $selectedPackages)->filter(fn ($update) => filled(data_get($update, 'risk')))->count();
                            @endphp
                            <x-forms.button type="button" wire:click="$set('selectedPackages', [])">{{ __('server.clear_selection') }}</x-forms.button>
                            {{-- The dialog has wire:ignore; a new key renders it again when the selection changes. --}}
                            <div wire:key="update-selected-{{ md5(implode(',', $selectedPackages)) }}">
                            <x-modal-confirmation :title="__('server.update_selected_packages')"
                                buttonTitle="Update {{ count($selectedPackages) }} selected" isHighlightedButton
                                submitAction="updateSelectedPackages" :actions="[
                                    'Coolify updates ' . implode(', ', $selectedPackages) . '.',
                                    $selectedRisky > 0
                                        ? $selectedRisky . ' of them can restart Docker, the running containers, or core system services, or need a reboot.'
                                        : 'Some services on the server can restart.',
                                ]"
                                warningMessage="Coolify cannot roll back a package update. Check the update logs when it is done."
                                :confirmWithText="false" :confirmWithPassword="false" step2ButtonText="Update" />
                            </div>
                        @else
                        <x-modal-confirmation :title="__('server.confirm_package_update')" :buttonTitle="__('server.update_all_packages_2')"
                            isHighlightedButton submitAction="updateAllPackages" :actions="[
                                'All packages will be updated to their latest available versions.',
                                $riskyUpdates > 0
                                    ? $riskyUpdates . ' ' . Str::plural('update', $riskyUpdates) . ' can restart Docker, the running containers, or core system services, or need a reboot.'
                                    : 'Some services on the server can restart.',
                            ]"
                            :confirmationText="__('server.update_all_packages')"
                            confirmationLabel="Confirm by entering the text below"
                            :shortConfirmationLabel="__('common.confirmation')" :confirmWithPassword="false"
                            step2ButtonText="Update All Packages" />
                        @endif
                    @endcan
                </x-slot:actions>

                @if ($fullUpgradeOnly)
                    <div class="px-4 pt-4">
                        <x-callout type="info" :title="__('server.full_system_upgrade_only')">
                            {{ __('server.arch_linux_does_not_support_partial') }}
                        </x-callout>
                    </div>
                @endif

                @if ($shownUpdates->isEmpty())
                    <div class="p-6">
                        <x-empty size="sm" :title="__('server.no_matching_updates')"
                            :description="__('server.try_another_package_name_or_clear')" icon-name="search" />
                    </div>
                @else
                <div class="data-table">
                    @php
                        $canSelect = ! $fullUpgradeOnly && auth()->user()?->can('update', $server);
                    @endphp
                    <div class="data-table-header package-updates-table-grid">
                        <span class="flex items-center">
                            @if ($canSelect)
                                <input type="checkbox" wire:click="toggleAllPackages" @checked($allMatchingSelected)
                                    aria-label="{{ __('server.select_all_packages') }}" wire:loading.attr="disabled"
                                    class="size-4 cursor-pointer rounded-sm border-neutral-300 text-accent focus:ring-accent dark:border-white/20 dark:bg-transparent" />
                            @endif
                        </span>
                        <span>{{ __('common.package') }}</span>
                        <span>{{ __('server.new_version') }}</span>
                    </div>
                    @foreach ($shownUpdates as $update)
                        <div wire:key="package-update-{{ data_get($update, 'package') }}-{{ data_get($update, 'architecture') }}"
                            class="data-table-row package-updates-table-grid border-b border-neutral-200 last:border-b-0 dark:border-white/[0.08]">
                            <div class="flex items-center">
                                @if ($canSelect)
                                    <input type="checkbox" wire:model.live="selectedPackages" value="{{ data_get($update, 'package') }}"
                                        id="select-package-{{ data_get($update, 'package') }}"
                                        aria-label="Select {{ data_get($update, 'package') }}"
                                        class="size-4 cursor-pointer rounded-sm border-neutral-300 text-accent focus:ring-accent dark:border-white/20 dark:bg-transparent" />
                                @endif
                            </div>
                            <label for="select-package-{{ data_get($update, 'package') }}" class="flex min-w-0 cursor-pointer items-center gap-2">
                                @if (filled(data_get($update, 'risk')))
                                    <span class="shrink-0" data-tooltip="{{ \App\Actions\Server\CheckUpdates::RISK_LABELS[data_get($update, 'risk')] ?? '' }}">
                                        <x-reicon name="alert-triangle" class="size-4 text-red-500" />
                                        <span class="sr-only">{{ \App\Actions\Server\CheckUpdates::RISK_LABELS[data_get($update, 'risk')] ?? '' }}</span>
                                    </span>
                                @endif
                                <span class="min-w-0 truncate font-mono text-[12px] text-neutral-950 dark:text-fg">
                                    {{ data_get($update, 'package') }}
                                </span>
                                @if (data_get($update, 'security'))
                                    <x-status-badge status="Security" type="error" />
                                @endif
                            </label>
                            <div class="min-w-0">
                                <p class="truncate font-mono text-[12px] text-neutral-700 dark:text-fg-dim">
                                    {{ data_get($update, 'new_version') }}
                                </p>
                                @if (data_get($update, 'current_version') && data_get($update, 'current_version') !== 'unknown')
                                    <p class="mt-0.5 truncate text-[10px] text-neutral-500 dark:text-fg-faint">
                                        {{ __('server.current') }} {{ data_get($update, 'current_version') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    <x-table-pagination :from="$shownUpdates->firstItem() ?? 0" :to="$shownUpdates->lastItem() ?? 0"
                        :total="$shownUpdates->total()" :current-page="$shownUpdates->currentPage()"
                        :last-page="$shownUpdates->lastPage()" wire-target="previousPage,nextPage,perPage"
                        previous-action="previousPage" next-action="nextPage">
                        <x-slot:pageSize>
                            <x-page-size-select model="perPage" livewire
                                storage-key="coolify.page-size.server-package-updates" />
                        </x-slot:pageSize>
                    </x-table-pagination>
                </div>
                @endif
            </x-application.settings-section>
        @endif

        @if (! $checking && ! $error && count($heldUpdates) > 0)
            <x-application.settings-section id="server-held-updates-section" :title="__('server.held_back_updates')"
                :helper="__('server.the_package_manager_does_not_install')"
                flush>
                <x-slot:badges>
                    <x-status-badge :status="count($heldUpdates) . ' held'" type="warning" />
                </x-slot:badges>
                <div class="data-table">
                    <div class="data-table-header held-updates-table-grid">
                        <span>{{ __('common.package') }}</span>
                        <span>{{ __('server.new_version') }}</span>
                        <span class="text-right">{{ __('common.reason') }}</span>
                    </div>
                    @foreach ($heldUpdates as $update)
                        <div wire:key="held-update-{{ data_get($update, 'package') }}-{{ data_get($update, 'architecture') }}"
                            class="data-table-row held-updates-table-grid border-b border-neutral-200 last:border-b-0 dark:border-white/[0.08]">
                            <span class="min-w-0 truncate font-mono text-[12px] text-neutral-950 dark:text-fg">
                                {{ data_get($update, 'package') }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-mono text-[12px] text-neutral-700 dark:text-fg-dim">
                                    {{ data_get($update, 'new_version') }}
                                </p>
                                <p class="mt-0.5 truncate text-[10px] text-neutral-500 dark:text-fg-faint">
                                    {{ __('server.current_update', ['update' => data_get($update, 'current_version')]) }}
                                </p>
                            </div>
                            <div class="flex justify-end">
                                <x-status-badge :status="\App\Actions\Server\CheckUpdates::HELD_REASON_LABELS[data_get($update, 'held_reason')] ?? 'Held'" type="warning" />
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-application.settings-section>
        @endif

        @endif
    </div>
    </div>
</div>
