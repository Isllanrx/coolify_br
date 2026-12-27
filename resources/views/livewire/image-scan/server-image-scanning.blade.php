<div>
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > Vulnerabilities | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    @php
        $costText = "Scans use up to {$cpuLimit} CPU and {$memoryLimit} of memory while they run. The vulnerability database and scanner images use about 4.5 GB of disk space. Allow extra space for saved package lists and temporary space for one image.";
        $pullState = match ($prepareState) {
            'pulling' => 'running',
            'updating_database', 'ready' => 'success',
            'failed' => in_array($failedStep, ['pulling', 'setup', 'connection', 'busy'], true) ? 'error' : 'success',
            default => 'idle',
        };
        $databaseState = match ($prepareState) {
            'pulling' => 'pending',
            'updating_database' => 'running',
            'ready' => 'success',
            'failed' => $failedStep === 'updating_database' ? 'error' : 'pending',
            default => 'idle',
        };
        $sectionHelper = collect([
            'Scan the images on this server for known vulnerabilities before and after deployments, and again at each rescan. Coolify also scans the operating system packages of the server at each rescan.',
            "Scanner tools: {$toolVersions}.",
            'Coolify downloads the latest vulnerability database at each rescan, between 02:00 and 05:00 server time, and before a scan when the database is older than 3 days.'
                .($builtAt ? ' Database built ' . $builtAt->diffForHumans() . '.' : ''),
            $diskUsed ? "Disk used by scanner data: {$diskUsed}." : null,
            $costText,
        ])->filter()->map(fn (string $line) => e($line))->implode('<br><br>');
    @endphp

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="security" activeSubMenu="vulnerabilities" />

        <div class="application-settings-form flex w-full min-w-0 flex-col gap-6">

            <x-application.settings-section id="server-image-scanning-section" :title="__('server.image_scanning')"
                :helper="$sectionHelper">
                @can('update', $server)
                    <x-slot:actions>
                        @if ($enabled && ($prepareState === null || $prepareState === 'failed'))
                            <x-forms.button type="button" wire:click="prepareScanner">
                                {{ $prepareState === 'failed' ? 'Try again' : 'Get scanner' }}
                            </x-forms.button>
                        @endif
                        {{-- Disabling forgets the cached state, but the files stay on the server. --}}
                        @if (! $enabled || $hasScannerData)
                            <x-modal-confirmation :title="__('server.delete_scanner_data_2')" :buttonTitle="__('server.delete_scanner_data')"
                                isErrorButton submitAction="deleteScannerData" temporaryDisableTwoStepConfirmation
                                :confirmWithText="false" :confirmWithPassword="false" :actions="[
                                    'Coolify removes the stored SBOMs, the vulnerability database, and the scanner images from this server.',
                                    'Scan results in Coolify stay. The next scan gets the scanner again.',
                                ]"
                                step2ButtonText="Delete scanner data" />
                        @endif
                        <div wire:key="image-scanning-change-{{ $enabled ? 'on' : 'off' }}">
                            <x-modal-confirmation
                                title="{{ $enabled ? 'Disable image scanning?' : 'Enable image scanning?' }}"
                                buttonTitle="{{ $enabled ? 'Disable' : 'Enable' }}"
                                submitAction="{{ $enabled ? 'disable' : 'enable' }}"
                                warningMessage="{{ $enabled ? 'New deployments and running images on this server are no longer checked for vulnerabilities. You can enable it again at any time.' : 'Scans run on this server and use its resources. You can disable it again at any time.' }}"
                                temporaryDisableTwoStepConfirmation :confirmWithText="false"
                                :confirmWithPassword="false" :actions="$enabled
                                    ? ['Coolify stops scanning the images and the operating system packages of this server.', 'Scan results and scanner data on the server stay.']
                                    : [$costText]"
                                step2ButtonText="{{ $enabled ? 'Disable image scanning' : 'Enable image scanning' }}"
                                :isHighlightedButton="! $enabled" />
                        </div>
                    </x-slot:actions>
                @endcan
                @if (! $enabled)
                    <x-empty size="sm" icon-name="shield-alert" :title="'Image scanning is off for '.$server->name.'.'"
                        description="{{ $costText }}">
                        @cannot('update', $server)
                            <x-slot:actions>
                                <span class="text-[13px] text-neutral-500 dark:text-fg-faint">{{ __('server.ask_a_team_admin_to_turn') }}</span>
                            </x-slot:actions>
                        @endcannot
                    </x-empty>
                @elseif ($prepareState !== 'ready')
                    <div class="divide-y divide-neutral-200 rounded-lg border border-neutral-200 dark:divide-white/[0.08] dark:border-white/[0.08]">
                        <x-checkpoint-item :title="__('server.get_scanner')" icon="download" :status="$pullState"
                            :description="match ($pullState) {
                                'running' => 'Pulling the scanner images.',
                                'success' => 'The scanner images are on this server.',
                                'error' => match ($failedStep) {
                                    'setup' => 'Coolify could not set up the scanner storage on the server. Check that the SSH user can run Docker commands.',
                                    'connection' => 'Coolify could not connect to the server. Check that the server is reachable, then try again.',
                                    'busy' => 'A scan used the server the whole time. Try again when the scans are complete.',
                                    default => 'Coolify could not pull the scanner images. Check that the server can reach ' . $registries . '.',
                                },
                                default => 'Not done yet.',
                            }" />
                        <x-checkpoint-item :title="__('server.update_database')" icon="database" :status="$databaseState"
                            :description="match ($databaseState) {
                                'running' => 'Downloading the vulnerability database.',
                                'success' => $builtAt ? 'Database built ' . $builtAt->diffForHumans() . '.' : 'The vulnerability database is up to date.',
                                'error' => 'Coolify could not download the vulnerability database.',
                                default => 'Not done yet.',
                            }" />
                    </div>
                @endif
                <div @class([
                    'mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]' => ! $enabled || $prepareState !== 'ready',
                ])>
                    @php
                        $cannotUpdate = auth()->user()->cannot('update', $server);
                    @endphp
                    <x-application.settings-subsection id="image-rescan-section" :title="__('server.rescans')"
                        :helper="__('server.a_rescan_checks_the_images_that')"
                        first>
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <x-forms.listbox id="rescanDays" :label="__('server.rescan_frequency')" onChange="$commit"
                                :disabled="$cannotUpdate"
                                :helper="__('server.with_never_coolify_scans_images_only')"
                                :options="$rescanOptions" />
                        </div>
                    </x-application.settings-subsection>
                    <x-application.settings-subsection id="image-scan-limits-section" :title="__('server.scanner_limits')"
                        :helper="__('server.limits_of_each_scanner_step_on')">
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <x-forms.listbox id="scannerSyftTimeout" :label="__('server.syft_time_limit')" onChange="$commit"
                                :disabled="$cannotUpdate"
                                :helper="__('server.time_to_export_one_local_image')"
                                :options="$timeoutOptions" />
                            <x-forms.listbox id="scannerGrypeTimeout" :label="__('server.grype_time_limit')" onChange="$commit"
                                :disabled="$cannotUpdate"
                                :helper="__('server.time_to_check_the_vulnerability_database')"
                                :options="$timeoutOptions" />
                            <x-forms.listbox id="scannerCpus" :label="__('server.scanner_cpu_limit')" onChange="$commit"
                                :disabled="$cannotUpdate"
                                :helper="__('server.cpus_that_each_scanner_step_can')"
                                :options="$cpuOptions" />
                            <x-forms.listbox id="scannerMemoryMb" :label="__('server.scanner_memory_limit')" onChange="$commit"
                                :disabled="$cannotUpdate"
                                :helper="__('server.memory_that_each_scanner_step_can')"
                                :options="$memoryOptions" />
                        </div>
                    </x-application.settings-subsection>
                    <div class="mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                        <livewire:image-scan.scan-settings scope-type="server" :scope-uuid="$server->uuid" :embedded="true"
                            :key="'server-image-scan-settings-'.$server->uuid" />
                    </div>
                </div>
            </x-application.settings-section>

            <livewire:server.security.host-vulnerabilities :server_uuid="$server->uuid" :key="'host-vulnerabilities-'.$server->uuid" />
        </div>
    </div>
</div>
