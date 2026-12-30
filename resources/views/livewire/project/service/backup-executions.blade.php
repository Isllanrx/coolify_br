<div x-on:open-backup-download.window="window.location.href = $event.detail.url">
    @if (count($pendingDownloads) > 0)
        <div wire:poll.3s="checkDownloads" class="hidden"></div>
    @endif
    @if ($executions->onFirstPage())
        <div wire:poll.5000ms class="hidden"></div>
    @endif
    @php
        $server = $service->server;
    @endphp
    @if ($selectedExecution)
        <x-modal-input :title="__('common.backup_execution')" wireOpen="executionModalOpen" :wireIgnore="false" isLarge>
            <x-slot:content><span></span></x-slot:content>
            <div class="flex flex-col gap-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.target') }}</p><p class="mt-1 text-sm font-medium">{{ $selectedExecution['target'] }}</p></div>
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.status') }}</p><p class="mt-1 text-sm font-medium">{{ str($selectedExecution['status'])->headline() }}</p></div>
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.started') }}</p><p class="mt-1 text-sm font-medium" title="{{ $selectedExecution['started_at']->diffForHumans() }}">{{ formatDateInServerTimezone($selectedExecution['started_at'], $server) }}</p></div>
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ $selectedExecution['status'] === 'running' ? 'Running for' : 'Ended' }}</p><p class="mt-1 text-sm font-medium">@if ($selectedExecution['status'] === 'running'){{ calculateDuration($selectedExecution['started_at'], now()) }}@else{{ formatDateInServerTimezone($selectedExecution['finished_at'], $server) }}<span class="block text-xs font-normal text-neutral-500 dark:text-fg-dim">{{ __('common.took_selected_execution', ['selected_execution' => calculateDuration($selectedExecution['started_at'], $selectedExecution['finished_at'])]) }}</span>@endif</p></div>
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.size') }}</p><p class="mt-1 text-sm font-medium">{{ $selectedExecution['size'] ? formatBytes($selectedExecution['size']) : '-' }}</p></div>
                </div>
                @if ($selectedExecution['filename'])
                    <div>
                        <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.backup_path') }}</p>
                        <div class="mt-1 flex items-center gap-2 rounded-md bg-neutral-100 p-3 dark:bg-black/20">
                            <code class="min-w-0 flex-1 overflow-x-auto text-xs">{{ $selectedExecution['filename'] }}</code>
                            <x-copy-button :value="$selectedExecution['filename']" :label="__('common.copy_backup_path')" />
                        </div>
                    </div>
                @endif
                @if ($selectedExecution['message'])
                    <div><p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('common.output') }}</p><pre class="mt-1 max-h-80 overflow-auto rounded-md bg-neutral-100 p-3 font-mono text-xs whitespace-pre-wrap dark:bg-black/20">{{ $selectedExecution['message'] }}</pre></div>
                @endif
            </div>
        </x-modal-input>
    @endif

    <x-application.settings-section :title="__('common.executions')"
        :helper="__('service.review_backup_runs_across_every_database')" flush>
        @if ($executions->total() > 10)
            <x-slot:actions>
                <x-page-size-select model="perPage" livewire />
            </x-slot:actions>
        @endif
        @if ($executions->isEmpty())
            <x-empty size="sm" :title="__('common.no_backup_executions')"
                :description="__('common.execution_history_appears_here_after_a')" icon-name="browser-terminal" />
        @else
            <div class="data-table relative w-full overflow-x-auto">
                <x-table.loading target="previousPage,nextPage,setPage,perPage,sortExecutions" text="Loading executions..." />
                <div class="flex min-w-[64rem] flex-col">
                <div class="data-table-header service-backup-table-grid">
                    <x-table.sort-header :label="__('common.target')" asc="target_asc" desc="target_desc" action="sortExecutions" :current="$sortBy" />
                    <x-table.sort-header :label="__('common.type')" asc="type_asc" desc="type_desc" action="sortExecutions" :current="$sortBy" />
                    <x-table.sort-header :label="__('common.schedule')" asc="schedule_asc" desc="schedule_desc" action="sortExecutions" :current="$sortBy" />
                    <x-table.sort-header :label="__('common.status')" asc="status_asc" desc="status_desc" action="sortExecutions" :current="$sortBy" />
                    <x-table.sort-header :label="__('common.time')" asc="started_asc" desc="started_desc" first="desc" action="sortExecutions" :current="$sortBy" />
                    <x-table.sort-header :label="__('common.size')" asc="size_asc" desc="size_desc" first="desc" action="sortExecutions" :current="$sortBy" />
                    <span class="text-right">{{ __('common.actions') }}</span>
                </div>
                @foreach ($executions as $execution)
                    @php
                        $statusType = match ($execution['status']) {
                            'success' => 'success',
                            'failed' => 'error',
                            'running' => 'warning',
                            default => 'neutral',
                        };
                    @endphp
                    <div wire:key="service-backup-execution-{{ $execution['id'] }}"
                        wire:click="openExecution('{{ $execution['uuid'] }}')"
                        wire:keydown.enter="openExecution('{{ $execution['uuid'] }}')" role="button" tabindex="0"
                        class="data-table-row service-backup-table-grid cursor-pointer text-left text-[13px] text-neutral-700 dark:text-fg-dim">
                        <span class="flex min-w-0 items-center gap-2 font-medium text-neutral-950 dark:text-fg">
                            <span class="truncate" title="{{ $execution['target'] }}">{{ $execution['target'] }}</span>
                            @if ($execution['s3_tooltip'])
                                <span tabindex="0" data-tooltip="{{ $execution['s3_tooltip'] }}"
                                    aria-label="{{ $execution['s3_tooltip'] }}"
                                    class="shrink-0 rounded-full bg-neutral-100 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-neutral-600 dark:bg-white/[0.06] dark:text-fg-dim">S3</span>
                            @endif
                        </span>
                        <span>{{ $execution['type'] }}</span><span>{{ $execution['schedule'] }}</span>
                        <span><x-status-badge :status="str($execution['status'])->headline()" :type="$statusType" /></span>
                        <span>
                            <span class="block text-[11px] text-neutral-500 dark:text-fg-faint" tabindex="0"
                                title="Started: {{ formatDateInServerTimezone($execution['started_at'], $server) }}@if ($execution['status'] !== 'running')&#10;Ended: {{ formatDateInServerTimezone($execution['finished_at'], $server) }}@endif">
                                @if ($execution['status'] === 'running')
                                    {{ __('common.running_for_now', ['now' => calculateDuration($execution['started_at'], now())]) }}
                                @else
                                    <span class="block text-[13px] text-black dark:text-fg">{{ formatDateInServerTimezone($execution['finished_at'], $server) }}</span>
                                    {{ $execution['finished_at']->diffForHumans() }} · {{ calculateDuration($execution['started_at'], $execution['finished_at']) }}
                                @endif
                            </span>
                        </span>
                        <span>{{ $execution['size'] ? formatBytes($execution['size']) : '-' }}</span>
                        <span class="flex justify-end">
                            @if ($execution['download_url'] && $s3Downloads)
                                <button type="button" wire:click.stop="downloadExecution('{{ $execution['uuid'] }}')"
                                    class="icon-button shrink-0" title="{{ __('common.download_backup') }}" aria-label="{{ __('common.download_backup') }}">
                                    <x-reicon name="upload" class="size-3.5 rotate-180" />
                                </button>
                            @elseif ($execution['download_url'])
                                <a href="{{ $execution['download_url'] }}" target="_blank" rel="noopener"
                                    @click.stop class="icon-button shrink-0" title="{{ __('common.download_backup') }}"
                                    aria-label="{{ __('common.download_backup') }}">
                                    <x-reicon name="upload" class="size-3.5 rotate-180" />
                                </a>
                            @endif
                        </span>
                    </div>
                @endforeach
                </div>
                @if ($executions->hasPages())
                    <x-table-pagination :from="$executions->firstItem()" :to="$executions->lastItem()"
                        :total="$executions->total()" :current-page="$executions->currentPage()" :last-page="$executions->lastPage()"
                        wire-target="previousPage,nextPage,setPage,perPage"
                        previous-action="previousPage('executionsPage')" next-action="nextPage('executionsPage')" />
                @endif
            </div>
        @endif
    </x-application.settings-section>
</div>
