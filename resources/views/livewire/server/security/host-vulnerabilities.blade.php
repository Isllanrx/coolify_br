<div>
        <x-process-dialog @startupdate.window="processDialogOpen = true" closeWithX size="xl">
            <x-slot:title>{{ __('server.package_update_logs') }}</x-slot:title>
            <x-slot:content>
                <div class="flex h-full min-h-0 flex-col">
                    <livewire:activity-monitor fullHeight />
                </div>
            </x-slot:content>
        </x-process-dialog>
        @php
            $hostSummary = $hostScan?->summary;
            $rebootRequired = data_get($result, 'reboot_required') === true;
            $hostScanError = $hostScan?->error_code?->message([...($hostScan->error_context ?? []), 'server' => $server->name]);
        @endphp
        <x-application.settings-section id="server-host-vulnerabilities-section" :title="__('common.vulnerabilities')"
            :helper="__('server.known_vulnerabilities_in_the_operating_system_packages')"
            flush>
            <x-slot:badges>
                @if ($hostScanError && ! $hostScanRunning)
                    <x-status-badge status="Scan failed" type="error" />
                @endif
                @if ($hostSummary)
                    @foreach (['critical', 'high'] as $severity)
                        @if (($hostSummary[$severity] ?? 0) > 0)
                            <x-image-scan.severity-badge :severity="$severity" :count="$hostSummary[$severity]" />
                        @endif
                    @endforeach
                    @if (($hostSummary['exploited'] ?? 0) > 0)
                        <x-status-badge :status="$hostSummary['exploited'] . ' exploited'" type="error" />
                    @endif
                    @if (array_sum(array_intersect_key($hostSummary, array_flip(['critical', 'high', 'medium', 'low', 'unknown']))) === 0)
                        <x-status-badge status="No relevant problems" type="success" />
                    @endif
                @elseif (! $hostScanAvailable)
                    <x-status-badge status="Off" type="neutral" />
                @elseif (! $hostScanRunning)
                    <x-status-badge status="Not scanned yet" type="neutral" />
                @endif
            </x-slot:badges>
            @if ($hostFindings !== [] || $hostScanAvailable)
                <x-slot:actions>
                    @if ($hostFindings !== [])
                        <div class="w-56">
                            <x-table.search :placeholder="__('common.search_by_id_or_package')" loading-target="search"
                                wire:model.live.debounce.300ms="search" />
                        </div>
                        <x-image-scan.export-menu :count="$shownCount" />
                    @endif
                    @if ($hostScanAvailable)
                        @can('update', $server)
                            <x-forms.button type="button" wire:click="scanHostPackages" :disabled="$hostScanRunning">
                                @if ($hostScanRunning)
                                    <x-loading compact />
                                    {{ __('server.scanning') }}
                                @else
                                    <x-reicon name="refresh" class="size-3.5" />
                                    {{ __('common.scan_now') }}
                                @endif
                            </x-forms.button>
                        @endcan
                    @endif
                </x-slot:actions>
            @endif

            @if (! $hostScanAvailable && ! $hostScan)
                <div class="p-4">
                    <x-empty size="sm" icon-name="shield-alert" :title="'Image scanning is off for '.$server->name.'.'"
                        :description="__('server.enable_image_scanning_below_to_also')">
                        <x-slot:actions>
                            <a class="text-[13px] font-medium underline" href="#server-image-scanning-section">{{ __('server.image_scanning_settings') }}</a>
                        </x-slot:actions>
                    </x-empty>
                </div>
            @else
                <div class="flex flex-col gap-3 p-4" @if ($hostScanRunning) wire:poll.10s="loadResult" @endif>
                    <div class="flex flex-wrap items-center gap-2 text-sm text-neutral-600 dark:text-fg-dim">
                        <span>
                            {{ __('server.last_scan') }}
                            @if ($hostScan?->scanned_at)
                                <span title="{{ $hostScan->scanned_at->toDateTimeString() }}">{{ $hostScan->scanned_at->diffForHumans() }}</span>
                            @else
                                never
                            @endif
                        </span>
                        @if ($hostSummary)
                            @if (($hostSummary['medium'] ?? 0) > 0)
                                <x-image-scan.severity-badge severity="medium" :count="$hostSummary['medium']" />
                            @endif
                            @if (($hostSummary['fixable'] ?? 0) > 0)
                                <x-status-badge :status="$hostSummary['fixable'] . ' fixed by an update'" type="warning" />
                            @endif
                        @endif
                    </div>
                    @if ($hostFindings !== [] && ($hostScan->findings_truncated || ! $result))
                        <p class="text-[12px] text-neutral-500 dark:text-fg-faint">
                            @if ($hostScan->findings_truncated)
                                {{ __('server.only_the_most_important_vulnerabilities_of') }}
                            @endif
                            @if (! $result)
                                {{ __('server.run_check_for_updates_to_see') }}
                            @endif
                        </p>
                    @endif

                    @if ($rebootRequired)
                        <x-callout type="warning" :title="__('server.reboot_required')">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span>
                                    @if (($kernelStatusCounts['fixed_after_reboot'] ?? 0) > 0)
                                        The server runs kernel <span class="font-mono">{{ $runningKernel }}</span>, which has {{ $kernelStatusCounts['fixed_after_reboot'] }}
                                        listed {{ Str::plural('vulnerability', $kernelStatusCounts['fixed_after_reboot']) }}. The fixed kernel
                                        <span class="font-mono">{{ $bootKernel }}</span> is installed and is the boot kernel. Reboot the server to start it.
                                    @elseif ($runningKernel && $bootKernel && $bootKernel !== $runningKernel)
                                        Kernel <span class="font-mono">{{ $bootKernel }}</span> is installed and starts after a reboot. The server now runs
                                        <span class="font-mono">{{ $runningKernel }}</span>. No listed vulnerability needs this reboot.
                                    @else
                                        {{ __('server.some_installed_updates_apply_only_after') }}
                                    @endif
                                </span>
                                @can('update', $server)
                                    <x-modal-confirmation :title="__('server.reboot_server_2')" :buttonTitle="__('server.reboot_server')" isErrorButton
                                        submitAction="rebootServer"
                                    warningMessage="The containers on this server stop until the server is back." :actions="[
                                            'The server reboots in a few seconds.',
                                            'All containers on this server stop, and the containers with a restart policy start again after the reboot.',
                                            'The server is not reachable for a few minutes.',
                                        ]"
                                        confirmationText="{{ $server->name }}"
                                        confirmationLabel="Enter the server name to confirm"
                                        :shortConfirmationLabel="__('common.server_name_2')" :confirmWithPassword="false"
                                        step2ButtonText="Reboot server" />
                                @endcan
                            </div>
                        </x-callout>
                    @endif
                    @if ($otherKernelCount > 0)
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-[12px] text-neutral-500 dark:text-fg-faint">
                            <span>{{ $otherKernelCount }} {{ Str::plural('vulnerability', $otherKernelCount) }} in installed kernels that do not run {{ $showOtherKernels ? 'shown' : 'hidden' }}. No risk now.</span>
                            <button type="button" wire:click="$toggle('showOtherKernels')" class="cursor-pointer font-medium underline underline-offset-4">
                                {{ $showOtherKernels ? 'Hide' : 'Show' }}
                            </button>
                            @if ($hasOldKernels)
                                @can('update', $server)
                                    <x-server.remove-unused-packages-button :packageManager="data_get($result, 'package_manager')" :buttonTitle="__('server.remove_old_kernels')" />
                                @endcan
                            @endif
                        </div>
                    @endif
                    @if ($hostScanError)
                        <x-callout type="danger" :title="__('server.the_last_scan_failed')">
                            {{ $hostScanError }}
                            @can('update', $server)
                                <x-image-scan.error-log :detail="data_get($hostScan->error_context, 'detail')" />
                            @endcan
                        </x-callout>
                    @endif
                    @if ($hostScan?->eol)
                        <x-callout type="warning" :title="__('server.operating_system_is_end_of_life')">
                            {{ __('server.eol_eol_2_gets_no_security', ['eol' => data_get($hostScan->eol, 'name'), 'eol_2' => data_get($hostScan->eol, 'version')]) }}
                        </x-callout>
                    @endif
                    @if ($hostScan?->scanned_at && $hostFindings === [])
                        <x-empty size="sm" :title="__('server.no_relevant_vulnerabilities')"
                            :description="__('server.the_installed_packages_have_no_critical')"
                            icon-name="check-circle" />
                    @endif
                </div>

                @if ($hostFindings !== [] && $shownHostFindings->isEmpty())
                    <div class="border-t border-neutral-200 p-6 dark:border-white/[0.08]">
                        <x-empty size="sm" :title="__('server.no_matching_vulnerabilities')"
                            :description="__('server.try_another_id_or_package_or')" icon-name="search" />
                    </div>
                @elseif ($hostFindings !== [])
                    <div class="data-table">
                        <div class="data-table-header host-vulnerabilities-table-grid">
                            <x-table.sort-header :label="__('server.vulnerability')" asc="vulnerability_asc" desc="vulnerability_desc" action="sortFindings" :current="$sortBy" />
                            <x-table.sort-header :label="__('common.package')" asc="package_asc" desc="package_desc" action="sortFindings" :current="$sortBy" />
                            <x-table.sort-header :label="__('server.fixed_in')" asc="fixed_asc" desc="fixed_desc" action="sortFindings" :current="$sortBy" />
                            <div class="flex justify-end">
                                <x-table.sort-header :label="__('common.severity')" asc="severity_asc" desc="severity_desc" first="desc" action="sortFindings" :current="$sortBy" />
                            </div>
                            <span class="text-right">{{ __('common.action') }}</span>
                        </div>
                        @foreach ($shownHostFindings as $finding)
                            @php
                                $signal = \App\Services\ImageScan\SecurityRules::exploitSignal($finding);
                                $fixingUpdates = \App\Actions\Server\CheckUpdates::fixingUpdates($finding->package, $result);
                                $isOwnUpdate = count($fixingUpdates) === 1 && data_get($fixingUpdates[0], 'package') === $finding->package;
                                $updateRisks = collect($fixingUpdates)->pluck('risk')->filter()->unique()->values();
                                $updateRiskLabels = $updateRisks->map(fn ($risk) => \App\Actions\Server\CheckUpdates::RISK_LABELS[$risk] ?? null)->filter()->values()->all();
                                $kernelStatus = \App\Actions\Server\CheckUpdates::kernelStatus($finding->package, $finding->version, $finding->fixedIn, $result);
                                $isOtherKernel = \App\Actions\Server\CheckUpdates::isOtherKernelPackage($finding->package, $finding->version, $runningKernel);
                                $isOldKernel = $isOtherKernel && $kernelStatus !== 'runs_after_reboot';
                                if ($isOtherKernel) {
                                    $fixingUpdates = [];
                                    $updateRiskLabels = [];
                                }
                                $advisoryUrl = \App\Services\ImageScan\ResourceScans::advisoryUrl($finding->displayId);
                                $likelihood = \App\Services\ImageScan\ResourceScans::exploitLikelihood($finding->epss);
                                $aliases = array_values(array_filter($finding->aliases, fn (string $alias) => $alias !== $finding->displayId));
                            @endphp
                            <div wire:key="host-finding-{{ $finding->id }}-{{ $finding->package }}-{{ $finding->artifactId }}"
                                x-data="{ open: false }"
                                class="border-b border-neutral-200 last:border-b-0 dark:border-white/[0.08]">
                                <div x-on:click="open = ! open"
                                    class="data-table-row host-vulnerabilities-table-grid w-full cursor-pointer text-left hover:bg-neutral-50 dark:hover:bg-white/[0.03]">
                                    <div class="flex min-w-0 items-start gap-1.5">
                                        <x-reicon name="chevron-down" class="mt-0.5 size-3.5 shrink-0 text-neutral-500 transition-transform duration-150 dark:text-fg-faint"
                                            ::class="open ? 'rotate-0' : '-rotate-90'" />
                                        <div class="min-w-0">
                                            <p class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                                <button type="button" x-on:click.stop="open = ! open" :aria-expanded="open ? 'true' : 'false'"
                                                    aria-label="Show details of {{ $finding->displayId }}"
                                                    class="shrink-0 cursor-pointer font-mono text-[12px] text-neutral-950 dark:text-fg">{{ $finding->displayId }}</button>
                                                @if ($signal === \App\Services\ImageScan\SecurityRules::EXPLOITED)
                                                    <x-status-badge status="Exploited" type="error" />
                                                @elseif ($signal === \App\Services\ImageScan\SecurityRules::LIKELY)
                                                    <x-status-badge status="Likely exploited" type="warning" />
                                                @endif
                                            </p>
                                            @if (filled($finding->title))
                                                <p class="mt-0.5 truncate text-[11px] text-neutral-500 dark:text-fg-faint">{{ $finding->title }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-mono text-[12px] text-neutral-700 dark:text-fg-dim">{{ $finding->package }}</p>
                                        <p class="mt-0.5 truncate text-[10px] text-neutral-500 dark:text-fg-faint">{{ __('server.installed_version', ['version' => $finding->version]) }}</p>
                                    </div>
                                    <div class="flex min-w-0 flex-col items-start gap-1">
                                        <span class="truncate font-mono text-[12px] text-neutral-700 dark:text-fg-dim">{{ $finding->fixedIn ?? 'No fix yet' }}</span>
                                        @if ($kernelStatus === 'fixed_after_reboot')
                                            <x-status-badge status="Fix installed, reboot needed" type="warning" />
                                        @elseif ($isOldKernel)
                                            <x-status-badge status="Kernel not running" type="neutral" />
                                        @elseif ($kernelStatus === 'runs_after_reboot')
                                            <x-status-badge status="Runs after the reboot" type="neutral" />
                                        @endif
                                        @if ($fixingUpdates !== [])
                                            <x-status-badge :status="$isOwnUpdate ? 'Update available: ' . data_get($fixingUpdates[0], 'new_version') : 'Kernel update available'" type="success" />
                                        @endif
                                        @foreach ($updateRiskLabels as $riskLabel)
                                            <span class="flex items-center gap-1 text-[10px] text-neutral-500 dark:text-fg-faint">
                                                <x-reicon name="alert-triangle" class="size-3 shrink-0 text-red-500" />
                                                {{ $riskLabel }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <div class="flex justify-end">
                                        <x-image-scan.severity-badge :severity="$finding->severity" />
                                    </div>
                                    <div class="flex justify-end" x-on:click.stop>
                                        @if ($fixingUpdates !== [])
                                            @can('update', $server)
                                                @if ($updateRiskLabels !== [])
                                                    <x-modal-confirmation title="Update {{ $isOwnUpdate ? $finding->package : 'the kernel' }}?" :buttonTitle="__('common.update')"
                                                        submitAction="updateVulnerablePackage({{ Js::from($finding->package) }})" :actions="[
                                                            'Coolify updates ' . collect($fixingUpdates)->pluck('package')->implode(', ') . '.',
                                                            ...$updateRiskLabels,
                                                        ]"
                                                        warningMessage="Coolify cannot roll back a package update. Check the update logs when it is done."
                                                        :confirmWithText="false" :confirmWithPassword="false"
                                                        step2ButtonText="Update" />
                                                @else
                                                    <x-forms.button type="button"
                                                        wire:click="updateVulnerablePackage({{ Js::from($finding->package) }})">
                                                        {{ __('common.update') }}
                                                    </x-forms.button>
                                                @endif
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                                <dl x-show="open" x-cloak x-transition.opacity.duration.150ms
                                    class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-x-3 gap-y-1.5 px-4 pb-4 sm:grid-cols-[8rem_minmax(0,1fr)] sm:pl-9 text-[12px] text-neutral-700 dark:text-fg-dim">
                                    @if (filled($finding->summary ?: $finding->title))
                                        <dd class="col-span-2 mb-1 max-w-3xl leading-5">{{ $finding->summary ?: $finding->title }}</dd>
                                    @endif
                                    <dt class="text-neutral-500 dark:text-fg-faint">{{ __('common.package') }}</dt>
                                    <dd class="min-w-0 break-all font-mono">{{ $finding->package }}</dd>
                                    <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.installed') }}</dt>
                                    <dd class="min-w-0 break-all font-mono">{{ $finding->version }}</dd>
                                    <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.fixed_in') }}</dt>
                                    <dd class="min-w-0 break-all font-mono">{{ $finding->fixedIn ?? 'No fix yet' }}</dd>
                                    @if ($fixingUpdates !== [])
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('common.update') }}</dt>
                                        <dd class="min-w-0 break-words">
                                            @foreach ($fixingUpdates as $fixingUpdate)
                                                <span class="block break-all font-mono">{{ data_get($fixingUpdate, 'package') }} {{ data_get($fixingUpdate, 'new_version') }}</span>
                                            @endforeach
                                            @if ($updateRiskLabels !== [])
                                                <span class="block">{{ implode('. ', $updateRiskLabels) }}.</span>
                                            @endif
                                        </dd>
                                    @endif
                                    @if ($kernelStatus !== null || $isOtherKernel)
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.kernel') }}</dt>
                                        <dd class="min-w-0 break-words">
                                            @if ($kernelStatus === 'fixed_after_reboot')
                                                The server runs kernel <span class="font-mono">{{ $runningKernel }}</span>. The kernel that starts after a reboot has the fix. Reboot the server to use it.
                                            @elseif ($isOldKernel)
                                                No risk now: the server does not run this kernel (it runs <span class="font-mono">{{ $runningKernel }}</span>).
                                            @else
                                                {{ __('server.this_kernel_is_installed_but_the') }}
                                            @endif
                                        </dd>
                                    @endif
                                    @if ($finding->cvssScore !== null)
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.cvss_score') }}</dt>
                                        <dd>{{ number_format($finding->cvssScore, 1) }}</dd>
                                    @endif
                                    @if ($finding->kev)
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.exploited') }}</dt>
                                        <dd>{{ __('server.attackers_are_using_this_according_to') }}</dd>
                                    @elseif ($likelihood !== null)
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.exploit_likelihood') }}</dt>
                                        <dd>{{ $likelihood }}</dd>
                                    @endif
                                    @if ($aliases !== [])
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('common.also_known_as') }}</dt>
                                        <dd class="min-w-0 break-all font-mono">{{ implode(', ', $aliases) }}</dd>
                                    @endif
                                    @if ($advisoryUrl !== null)
                                        <dt class="text-neutral-500 dark:text-fg-faint">{{ __('server.advisory') }}</dt>
                                        <dd><a href="{{ $advisoryUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium underline underline-offset-4">{{ __('server.open_display_id', ['display_id' => $finding->displayId]) }}</a></dd>
                                    @endif
                                </dl>
                            </div>
                        @endforeach
                        <x-table-pagination :from="$shownHostFindings->firstItem() ?? 0" :to="$shownHostFindings->lastItem() ?? 0"
                            :total="$shownHostFindings->total()" :current-page="$shownHostFindings->currentPage()"
                            :last-page="$shownHostFindings->lastPage()" wire-target="previousPage,nextPage,perPage"
                            previous-action="previousPage" next-action="nextPage">
                            <x-slot:pageSize>
                                <x-page-size-select model="perPage" livewire
                                    storage-key="coolify.page-size.server-host-vulnerabilities" />
                            </x-slot:pageSize>
                        </x-table-pagination>
                    </div>
                @endif
            @endif
        </x-application.settings-section>
</div>
