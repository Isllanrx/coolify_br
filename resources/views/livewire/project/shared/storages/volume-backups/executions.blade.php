@if ($backup)
    @php
        $executionCount = method_exists($executions, 'total') ? $executions->total() : $executions->count();
        $currentPage = method_exists($executions, 'currentPage') ? $executions->currentPage() : 1;
        $lastPage = method_exists($executions, 'lastPage') ? $executions->lastPage() : 1;
        $server = $backup->server();
    @endphp

    <div wire:poll.5000ms="$refresh">
        <x-application.settings-section :title="__('common.executions')"
            :description="__('project.review_generated_archives_availability_and_cleanup')" flush>
            <x-slot:actions>
                <x-forms.button wire:click="cleanupFailed">{{ __('project.cleanup_failed') }}</x-forms.button>
                <x-modal-confirmation :title="__('common.cleanup_deleted_backup_entries')" isErrorButton
                    submitAction="cleanupDeleted()"
                    :actions="[__('project.this_permanently_deletes_backup_execution_entries'), __('project.this_only_removes_database_entries_not')]"
                    :confirmationText="__('common.cleanup_deleted_backups')"
                    confirmationLabel="Please confirm by typing 'cleanup deleted backups' below"
                    :shortConfirmationLabel="__('common.confirmation')">
                    <x-slot:trigger>
                        <x-forms.button isError>{{ __('project.cleanup_deleted') }}</x-forms.button>
                    </x-slot:trigger>
                </x-modal-confirmation>
            </x-slot:actions>

            @if ($executionCount > 0)
                <div class="data-table w-full overflow-x-auto">
                    <div
                        class="data-table-header volume-backup-executions-grid border-b border-neutral-200 bg-neutral-50 dark:border-white/[0.08] dark:bg-white/[0.05]">
                        <span>{{ __('common.status') }}</span>
                        <span>{{ __('common.archive') }}</span>
                        <span>{{ __('common.time') }}</span>
                        <span>{{ __('common.size') }}</span>
                        <span>{{ __('common.availability') }}</span>
                        <span class="text-right">{{ __('common.actions') }}</span>
                    </div>

                    @foreach ($executions as $execution)
                        @php
                            $finishedAt = $execution->finished_at ?? $execution->updated_at;
                            $statusLabel = match (true) {
                                $execution->status === 'running' => __('common.in_progress'),
                                $execution->status === 'success' && $execution->s3_uploaded === false => __('common.s3_warning'),
                                default => str($execution->status)->headline()->toString(),
                            };
                            $statusType = match ($execution->status) {
                                'running' => 'warning',
                                'success' => $execution->s3_uploaded === false ? 'warning' : 'success',
                                'failed' => 'error',
                                default => 'neutral',
                            };
                            $s3Replicas = $execution->s3Replicas;
                            $hasLiveS3Copies = $s3Replicas->isNotEmpty()
                                ? $s3Replicas->contains(fn ($replica) => $replica->s3_uploaded === true && ! $replica->s3_storage_deleted)
                                : $execution->s3_uploaded === true && ! $execution->s3_storage_deleted;
                            $executionCheckboxes = [];
                            $deleteActions = [];
                            if (! $execution->local_storage_deleted) {
                                $deleteActions[] = __('common.this_backup_will_be_permanently_deleted');
                            }
                            if ($hasLiveS3Copies) {
                                $executionCheckboxes[] = [
                                    'id' => 'delete_backup_s3',
                                    'label' => __('common.delete_the_selected_backup_permanently_from'),
                                ];
                            }
                            if (empty($deleteActions)) {
                                $deleteActions[] = __('common.this_backup_execution_record_will_be');
                            }
                            $recoveryPending = $execution->status !== 'running' && $execution->hasPendingRecovery();
                            $recoveryErrorLabel = match ($execution->recovery_error) {
                                's3_auth' => __('project.s3_credentials'),
                                's3_bucket' => __('project.s3_bucket_missing'),
                                'server_unreachable' => 'server unreachable',
                                'remote_command' => 'remote command failed',
                                default => 'unknown error',
                            };
                        @endphp

                        <div wire:key="volume-backup-execution-{{ $execution->id }}"
                            class="data-table-row volume-backup-executions-grid min-h-16 items-center gap-x-3 border-b border-neutral-200 text-[12px] last:border-b-0 dark:border-white/[0.07]">
                            <span>
                                <x-status-badge :status="$statusLabel" :type="$statusType" :pulse="$execution->status === 'running'" />
                            </span>

                            <span class="min-w-0">
                                <x-forms.copy-input :text="$execution->filename ?? __('project.no_archive_name')" />
                            </span>

                            <span class="text-[11px] text-neutral-500 dark:text-fg-faint"
                                title="{{ __('common.started_date', ['date' => formatDateInServerTimezone($execution->created_at, $server)]) }}@if ($execution->status !== 'running')&#10;{{ __('common.ended_date', ['date' => formatDateInServerTimezone($finishedAt, $server)]) }}@endif">
                                @if ($execution->status === 'running')
                                    {{ __('common.running_for') }} {{ calculateDuration($execution->created_at, now()) }}
                                @else
                                    <span class="block text-black dark:text-fg">{{ formatDateInServerTimezone($finishedAt, $server) }}</span>
                                    {{ $finishedAt->diffForHumans() }} · {{ calculateDuration($execution->created_at, $finishedAt) }}
                                @endif
                            </span>

                            <span class="tabular-nums text-neutral-500 dark:text-fg-dim">
                                {{ $execution->size > 0 ? formatBytes($execution->size) : '-' }}
                            </span>

                            <span class="flex flex-wrap gap-1">
                                <x-status-badge :status="$execution->local_storage_deleted ? __('common.local_deleted') : 'Local'"
                                    :type="$execution->local_storage_deleted ? 'neutral' : 'success'" />
                                @foreach ($s3Replicas as $replica)
                                    <x-status-badge wire:key="volume-backup-replica-{{ $replica->id }}"
                                        :label="$replica->s3?->name ?? __('common.removed_s3_storage')"
                                        :status="$replica->s3_storage_deleted
                                            ? 'deleted'
                                            : match ($replica->s3_uploaded) {
                                                true => null,
                                                false => 'failed',
                                                default => $execution->status === 'running' ? 'pending' : 'not uploaded',
                                            }"
                                        :type="$replica->s3_storage_deleted || $replica->s3_uploaded === null
                                            ? 'neutral'
                                            : ($replica->s3_uploaded ? 'success' : 'error')"
                                        :title="$this->canReadOutput() ? $replica->message : null" />
                                @endforeach
                                @if ($s3Replicas->isEmpty() && $execution->s3_uploaded !== null)
                                    <x-status-badge
                                        :status="$execution->s3_storage_deleted
                                            ? __('common.s3_deleted')
                                            : ($execution->s3_uploaded ? 'S3' : __('common.s3_failed'))"
                                        :type="$execution->s3_storage_deleted
                                            ? 'neutral'
                                            : ($execution->s3_uploaded ? 'success' : 'error')" />
                                @endif
                                @if ($recoveryPending)
                                    @if ($execution->recovery_needs_attention)
                                        <x-status-badge :status="__('project.needs_attention_reason', ['reason' => $recoveryErrorLabel])" type="error" />
                                    @else
                                        <x-status-badge status="Recovery pending" type="warning"
                                            :title="$execution->recovery_error ? __('project.last_attempt_reason', ['reason' => $recoveryErrorLabel]) : null" />
                                    @endif
                                @endif
                            </span>

                            <span class="flex items-center justify-end gap-1">
                                @if ($execution->status === 'success' && $execution->isDownloadable())
                                    <button type="button" class="icon-button shrink-0"
                                        x-on:click="download_volume_backup_file('{{ $execution->id }}')"
                                        title="{{ __('common.download_backup') }}" aria-label="{{ __('common.download_backup') }}">
                                        <x-reicon name="upload" class="size-3.5 rotate-180" />
                                    </button>
                                @endif
                                @if ($recoveryPending && $execution->status !== 'running')
                                    <x-table.row-actions :label="__('common.backup_actions')">
                                        <x-table.row-action wire:click="retryRecovery({{ $execution->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="retryRecovery({{ $execution->id }})">{{ __('project.retry_recovery') }}</x-table.row-action>
                                        <x-slot:danger>
                                            <x-modal-confirmation :title="__('common.confirm_backup_deletion')" buttonFullWidth
                                                submitAction="deleteBackup({{ $execution->id }})"
                                                :checkboxes="$executionCheckboxes" :actions="$deleteActions"
                                                confirmationText="{{ $execution->filename }}"
                                                confirmationLabel="Please confirm the execution of the actions by entering the Backup Filename below"
                                                :shortConfirmationLabel="__('common.backup_filename')">
                                                <x-slot:trigger>
                                                    <x-table.row-action>{{ __('common.delete') }}</x-table.row-action>
                                                </x-slot:trigger>
                                            </x-modal-confirmation>
                                        </x-slot:danger>
                                    </x-table.row-actions>
                                @elseif ($recoveryPending)
                                    <button type="button" class="icon-button shrink-0"
                                        wire:click="retryRecovery({{ $execution->id }})"
                                        wire:loading.attr="disabled" wire:target="retryRecovery({{ $execution->id }})"
                                        title="{{ __('project.retry_recovery') }}" aria-label="{{ __('project.retry_recovery') }}">
                                        <x-reicon name="refresh" class="size-3.5" />
                                    </button>
                                @elseif ($execution->status !== 'running')
                                    <x-modal-confirmation :title="__('common.confirm_backup_deletion')" isErrorButton
                                        submitAction="deleteBackup({{ $execution->id }})"
                                        :checkboxes="$executionCheckboxes" :actions="$deleteActions"
                                        confirmationText="{{ $execution->filename }}"
                                        confirmationLabel="Please confirm the execution of the actions by entering the Backup Filename below"
                                        :shortConfirmationLabel="__('common.backup_filename')">
                                        <x-slot:trigger>
                                            <button type="button"
                                                class="icon-button shrink-0 text-red-500 hover:text-red-600 dark:text-red-400 dark:hover:text-red-300"
                                                title="{{ __('common.delete_backup') }}" aria-label="{{ __('common.delete_backup') }}">
                                                <x-reicon name="trash" class="size-3.5" />
                                            </button>
                                        </x-slot:trigger>
                                    </x-modal-confirmation>
                                @endif
                            </span>

                            @if ($execution->message && $this->canReadOutput())
                                <pre
                                    class="volume-backup-execution-message col-span-6 min-w-0 max-w-full max-h-20 overflow-y-auto overflow-x-hidden bg-transparent py-2 text-[11px] break-words whitespace-pre-wrap text-neutral-600 dark:text-fg-dim">{{ $execution->message }}</pre>
                            @endif
                        </div>
                    @endforeach
                    <x-table-pagination :from="$executions->firstItem() ?? 0" :to="$executions->lastItem() ?? 0"
                        :total="$executionCount" :current-page="$currentPage" :last-page="$lastPage"
                        wire-target="previousPage,nextPage" previous-action="previousPage" next-action="nextPage">
                        <x-slot:pageSize>
                            <x-page-size-select model="perPage" livewire
                                storage-key="coolify.page-size.volume-backup-executions" />
                        </x-slot:pageSize>
                    </x-table-pagination>
                </div>
            @else
                <x-empty size="sm" :title="__('project.no_executions')"
                    :description="__('project.run_the_backup_schedule_to_create')"
                    icon-name="storages" />
            @endif
        </x-application.settings-section>
    </div>
@endif
