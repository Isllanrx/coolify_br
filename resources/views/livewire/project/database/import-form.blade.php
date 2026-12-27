<div x-data="{
    error: $wire.entangle('error'),
    filesize: $wire.entangle('filesize'),
    filename: $wire.entangle('filename'),
    s3FileSize: $wire.entangle('s3FileSize'),
    s3StorageId: $wire.entangle('s3StorageId'),
    s3Path: $wire.entangle('s3Path'),
    uploading: false,
    uploadProgress: 0,
    cancelUpload: null,
    restoreType: null,
    async upload(file) {
        if (! file || this.uploading) {
            return;
        }
        return @js($this->uploadsToS3) ? this.uploadToS3(file) : this.uploadToServer(file);
    },
    async uploadToServer(file) {
        const wire = this.$wire;
        const controller = new AbortController();
        this.cancelUpload = () => controller.abort();
        this.uploading = true;
        this.uploadProgress = 0;
        this.error = false;
        this.filename = null;
        this.filesize = null;
        wire.customLocation = '';
        try {
            await window.uploadInChunks(@js(route('upload.backup', ['databaseUuid' => $resourceUuid])), file, {
                onProgress: (progress) => this.uploadProgress = progress,
                signal: controller.signal,
            });
            this.filename = file.name;
            this.filesize = Number(file.size / 1024 / 1024).toFixed(2) + ' MB';
            await wire.selectUploadedFile(file.name);
        } catch (error) {
            this.error = true;
            wire.$dispatch('error', error.message);
        } finally {
            this.uploading = false;
            this.cancelUpload = null;
        }
    },
    {{-- Uploads the file in parts directly to the instance's import storage, with presigned URLs from the server. --}}
    async uploadToS3(file) {
        const wire = this.$wire;
        const controller = new AbortController();
        this.cancelUpload = () => controller.abort();
        this.uploading = true;
        this.uploadProgress = 0;
        this.error = false;
        this.filename = null;
        this.filesize = null;
        let started = false;
        try {
            started = await wire.startS3Upload(file.name, file.size);
            if (! started) {
                return;
            }
            await window.uploadPartsToS3(file, started, {
                onProgress: (progress) => this.uploadProgress = progress,
                signal: controller.signal,
            });
            await wire.completeS3Upload();
        } catch (error) {
            controller.abort();
            if (started) {
                await wire.abortS3Upload();
            }
            wire.$dispatch('error', error.message);
        } finally {
            this.uploading = false;
            this.cancelUpload = null;
        }
    },
}">
        <div class="flex flex-col gap-6">
            <x-callout type="danger" :title="__('database.restoring_a_backup_changes_database_data')">
                {{ __('database.review_the_source_and_import_command') }}
            </x-callout>

            <section>
                <h3 class="text-sm font-semibold text-black dark:text-fg">{{ __('database.restore_configuration') }}</h3>
                <p class="mt-0.5 text-xs text-neutral-500 dark:text-fg-dim">{{ __('database.configure_how_the_selected_backup_is') }}</p>
                <div class="mt-4 space-y-4">
            @if ($resourceDbType === 'standalone-postgresql' && $dumpAll)
                            <x-callout type="warning" :title="__('database.full_restore_runs_as_a_superuser')">
                                {{ __('database.restoring_all_databases_needs_a_postgresql') }}
                                <span class="mt-1 block">{{ __('database.the_backup_also_replaces_postgresql_administrator') }}</span>
                            </x-callout>
            @endif
                    @if ($resourceDbType === 'standalone-influxdb')
                        <x-callout type="warning" :title="__('database.the_restore_replaces_the_bucket')">
                            {{ __('database.coolify_restores_the_backup_into_a') }}
                        </x-callout>
                    @endif
                    @if ($resourceDbType === 'standalone-cassandra')
                        <x-callout type="warning" :title="__('database.the_restore_replaces_the_keyspaces_of')">
                            {{ __('database.coolify_drops_each_keyspace_that_the') }}
                        </x-callout>
                    @endif
                    @if (! in_array($resourceDbType, ['standalone-sqlite', 'standalone-influxdb', 'standalone-cassandra'], true))
                    <div class="max-w-sm">
                        <x-forms.listbox id="dumpAll" :label="__('database.backup_contents')" live :options="[
                            ['value' => true, 'label' => __('database.backup_contains_all_databases')],
                            ['value' => false, 'label' => __('database.backup_contains_one_database')],
                        ]" />
                    </div>
                    @endif
                    @if (in_array($resourceDbType, ['standalone-postgresql', 'postgresql'], true) && ! $dumpAll)
                        <div class="max-w-sm">
                            <x-forms.checkbox id="replaceExisting" live :label="__('database.replace_objects_that_already_exist')"
                                :helper="__('database.archive_backups_drops_matching_tables_functions')"
                                canGate="update" :canResource="$this->resource" />
                        </div>
                        <div class="max-w-sm">
                            <x-forms.checkbox id="keepOwners" live :label="__('database.keep_owners_and_privileges')"
                                :helper="__('database.archive_backups_restores_object_owners_and')"
                                canGate="update" :canResource="$this->resource" />
                        </div>
                    @endif
                    @if (in_array($resourceDbType, ['standalone-mysql', 'standalone-mariadb', 'mysql', 'mariadb'], true) && $dumpAll)
                        <div class="max-w-sm">
                            <x-forms.checkbox id="restoreMysqlUsers" live :label="__('database.restore_users_and_privileges_mysql_system')"
                                :helper="__('database.off_the_system_databases_mysql_sys')"
                                canGate="update" :canResource="$this->resource" />
                        </div>
                        @if ($restoreMysqlUsers)
                            <x-callout type="warning" :title="__('database.restoring_users_changes_passwords')">
                                {{ __('database.the_backup_replaces_all_users_passwords') }}
                                <span class="mt-1 block">{{ __('database.update_the_passwords_in_coolifys_database') }}</span>
                            </x-callout>
                        @endif
                    @endif
                    @if ($resourceDbType === 'standalone-sqlite' && count($this->sqliteDatabaseFiles) > 0)
                        <div class="max-w-sm">
                            <x-forms.listbox id="sqliteDatabase" :label="__('database.restore_into')" live
                                :helper="__('database.the_database_file_the_backup_replaces')"
                                :options="collect($this->sqliteDatabaseFiles)->map(fn ($file) => ['value' => $file, 'label' => $file])->all()"
                                canGate="update" :canResource="$this->resource" />
                        </div>
                    @endif
                    @if ($resourceDbType === 'standalone-mongodb')
                        <div class="max-w-sm">
                            <x-forms.checkbox id="replaceExisting" live :label="__('database.replace_collections_that_already_exist')"
                                :helper="__('database.drops_each_collection_from_the_backup')"
                                canGate="update" :canResource="$this->resource" />
                        </div>
                    @endif
                    <div x-data="{ showCommand: false }">
                        <button type="button" @click="showCommand = !showCommand" :aria-expanded="showCommand"
                            class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-black dark:text-fg-dim dark:hover:text-fg">
                            <x-reicon name="chevron-down" class="size-3.5 transition-transform"
                                ::class="showCommand ? '' : '-rotate-90'" />
                            <span x-text="showCommand ? 'Hide import command' : 'Show import command'">{{ __('database.show_import_command') }}</span>
                        </button>
                        <div x-cloak x-show="showCommand" class="mt-3">
                            <x-forms.textarea rows="10" readonly :label="__('database.import_command')"
                                :helper="__('database.coolify_detects_the_backup_format_sql')"
                                wire:model="restoreCommandText" canGate="update"
                                :canResource="$this->resource" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-t border-neutral-200 pt-6 dark:border-white/[0.06]">
                <h3 class="text-sm font-semibold text-black dark:text-fg">{{ __('database.backup_source') }}</h3>
                <p class="mt-0.5 text-xs text-neutral-500 dark:text-fg-dim">{{ __('database.choose_a_local_file_or_a') }}</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <button type="button" @click="restoreType = 'file'"
                        class="flex min-h-20 items-center gap-3 rounded-[10px] border p-3 text-left transition-colors"
                        :class="restoreType === 'file'
                            ? 'border-coollabs/35 bg-coollabs/[0.06] text-coollabs dark:border-brand-light/30 dark:bg-brand/[0.08] dark:text-brand-light'
                            : 'border-neutral-200 bg-white hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.05] dark:hover:border-white/[0.14]'">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 dark:bg-white/[0.06]">
                            <x-reicon name="file" class="size-4" />
                        </span>
                        <span>
                            <span class="block text-[13px] font-semibold">{{ __('common.file') }}</span>
                            <span class="mt-0.5 block text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('database.upload_a_backup_or_use_a') }}</span>
                        </span>
                    </button>

                @if (count($availableS3Storages) > 0)
                        <button type="button" @click="restoreType = 's3'"
                            class="flex min-h-20 items-center gap-3 rounded-[10px] border p-3 text-left transition-colors"
                            :class="restoreType === 's3'
                                ? 'border-coollabs/35 bg-coollabs/[0.06] text-coollabs dark:border-brand-light/30 dark:bg-brand/[0.08] dark:text-brand-light'
                                : 'border-neutral-200 bg-white hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.05] dark:hover:border-white/[0.14]'">
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 dark:bg-white/[0.06]">
                                <x-reicon name="storages" class="size-4" />
                            </span>
                            <span>
                                <span class="block text-[13px] font-semibold">{{ __('common.storage') }}</span>
                                <span class="mt-0.5 block text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('database.download_a_backup_from_a_backup') }}</span>
                            </span>
                        </button>
                @endif
                </div>

            {{-- File Restore Section --}}
            @can('update', $this->resource)
                <div x-cloak x-show="restoreType === 'file'"
                    class="mt-4">
                    <form class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <x-forms.input :label="__('database.file_path_on_the_server')"
                                placeholder="/home/user/backup.sql.gz" wire:model="customLocation"
                                x-model="$wire.customLocation" canGate="update"
                                :canResource="$this->resource" />
                        </div>
                        <x-forms.button wire:click="checkFile" x-bind:disabled="!$wire.customLocation"
                            canGate="update" :canResource="$this->resource">{{ __('database.check_file') }}</x-forms.button>
                    </form>

                    <div class="my-4 flex items-center gap-3 text-[10px] font-medium uppercase tracking-wide text-neutral-400 dark:text-fg-faint">
                        <span class="h-px flex-1 bg-neutral-200 dark:bg-white/[0.08]"></span>
                        {{ __('database.or_upload') }}
                        <span class="h-px flex-1 bg-neutral-200 dark:bg-white/[0.08]"></span>
                    </div>

                    <div>
                        <x-upload-drop-zone onFile="upload" busy="uploading" :message="__('database.select_or_drop_a_backup_file')"
                            :hint="$this->uploadsToS3 ? 'Maximum 10 GiB. Coolify deletes the uploaded file after the import, or after one day when it is not imported.' : 'Maximum 10 GiB.'" />
                        <div x-cloak x-show="uploading" class="mt-3 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-neutral-200 dark:bg-white/[0.08]">
                                <div class="h-full rounded-full bg-coollabs dark:bg-brand" :style="`width: ${uploadProgress}%`"></div>
                            </div>
                            <span class="text-[11px] tabular-nums text-neutral-500 dark:text-fg-faint" x-text="`${uploadProgress}%`"></span>
                            <x-forms.button @click="cancelUpload && cancelUpload()">{{ __('common.cancel') }}</x-forms.button>
                        </div>
                    </div>

                    <div x-cloak x-show="filename && !error"
                        class="mt-4 flex flex-col gap-3 rounded-lg border border-neutral-200 bg-white p-3 dark:border-white/[0.08] dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="truncate text-[12px] font-medium" x-text="filename ?? 'N/A'"></p>
                            <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-fg-faint"
                                x-show="filesize" x-text="filesize"></p>
                        </div>
                        <div class="shrink-0">
                            <x-modal-confirmation :title="__('database.restore_database_from_file')" :buttonTitle="__('database.restore_from_file')"
                                submitAction="runImport" isErrorButton>
                                <x-slot:button-title>
                                    {{ __('database.restore_from_file_2') }}
                                </x-slot:button-title>
                                {{ __('database.this_will') }}
                                <ul class="list-disc list-inside pt-2">
                                    <li>{{ __('database.copy_backup_file_to_database_container') }}</li>
                                    <li>{{ __('database.execute_restore_command') }}</li>
                                </ul>
                                <p class="pt-2 font-semibold text-error">{{ __('database.existing_objects_can_cause_the_import') }}</p>
                            </x-modal-confirmation>
                        </div>
                    </div>
                </div>
            @endcan

            {{-- Storage Restore Section --}}
            @if (count($availableS3Storages) > 0)
                @can('update', $this->resource)
                    @php
                        $s3StorageOptions = collect($availableS3Storages)
                            ->map(fn ($storage) => [
                                'value' => $storage['id'],
                                'label' => $storage['name']
                                    .($storage['description'] ? ' - '.$storage['description'] : ''),
                            ])
                            ->values()
                            ->all();
                    @endphp
                    <div x-cloak x-show="restoreType === 's3'"
                        class="mt-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-forms.listbox id="s3StorageId" :label="__('common.storage')" :options="$s3StorageOptions"
                                :placeholder="__('database.select_storage')" live />

                            <x-forms.input :label="__('database.file_path')"
                                :helper="__('database.path_to_the_backup_file_in')"
                                placeholder="/backups/database-backup.gz" wire:model.blur="s3Path"
                                wire:keydown.enter="checkS3File" canGate="update"
                                :canResource="$this->resource" />
                        </div>

                        <div class="mt-3 flex justify-end">
                            <x-forms.button wire:click="checkS3File" x-bind:disabled="!s3StorageId || !s3Path"
                                canGate="update" :canResource="$this->resource">
                                {{ __('database.check_file') }}
                            </x-forms.button>
                        </div>

                            @if ($s3FileSize)
                            <div
                                class="mt-4 flex flex-col gap-3 rounded-lg border border-neutral-200 bg-white p-3 dark:border-white/[0.08] dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="truncate text-[12px] font-medium">{{ $s3Path }}</p>
                                    <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-fg-faint">
                                        {{ formatBytes($s3FileSize ?? 0) }}</p>
                                </div>
                                <div class="shrink-0">
                                        <x-modal-confirmation :title="__('database.restore_database_from_storage')" :buttonTitle="__('database.restore_from_storage')"
                                            submitAction="restoreFromS3" isErrorButton>
                                            <x-slot:button-title>
                                            {{ __('database.restore_from_storage') }}
                                            </x-slot:button-title>
                                        {{ __('database.this_will') }}
                                            <ul class="list-disc list-inside pt-2">
                                                <li>{{ __('database.download_backup_from_the_storage') }}</li>
                                                <li>{{ __('database.copy_file_into_database_container') }}</li>
                                                <li>{{ __('database.execute_restore_command') }}</li>
                                            </ul>
                                        <p class="pt-2 font-semibold text-error">{{ __('database.existing_objects_can_cause_the_import') }}</p>
                                        </x-modal-confirmation>
                                </div>
                            </div>
                            @endif
                    </div>
                @endcan
            @endif
            </section>
        </div>

            <x-process-dialog @databaserestore.window="processDialogOpen = true" closeWithX size="xl">
                <x-slot:title>{{ __('database.database_restore_output') }}</x-slot:title>
                <x-slot:content>
                    <div class="flex h-full min-h-0 flex-col" wire:ignore>
                        <livewire:activity-monitor wire:key="database-restore-{{ $resourceUuid }}" fullHeight />
                    </div>
                </x-slot:content>
            </x-process-dialog>
</div>
