<form wire:submit="submit" class="flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section :title="__('common.backup_schedule')"
        :description="__('database.choose_what_to_back_up_when')">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                @if (! $backupEnabled)
                    <x-forms.button type="button" wire:click="toggleEnabled" wire:loading.attr="disabled"
                        wire:target="toggleEnabled" isHighlighted>
                        {{ __('common.enable_backup') }}
                    </x-forms.button>
                @else
                    <x-forms.button type="button" wire:click="toggleEnabled" wire:loading.attr="disabled"
                        wire:target="toggleEnabled">
                        {{ __('common.disable_backup') }}
                    </x-forms.button>
                @endif
                <livewire:project.database.backup-now-button :backup="$backup"
                    :key="'backup-now-'.$backup->uuid" />
            </div>
        </x-slot:actions>

        <div class="space-y-5">
            @php
                $isServiceSqlDatabase = $backup->database instanceof \App\Models\ServiceDatabase
                    && str($backup->database->databaseType())->contains(['postgres', 'mysql', 'mariadb']);
            @endphp
            @if ($backup->database_type === 'App\Models\StandalonePostgresql' && $backup->database_id !== 0
                    || $backup->database_type === 'App\Models\StandaloneMysql'
                    || $backup->database_type === 'App\Models\StandaloneMariadb'
                    || $isServiceSqlDatabase)
                <div class="grid w-full gap-4">
                    <x-forms.listbox id="dumpAll" :label="__('database.database_selection')" onChange="instantSave" :options="[
                        ['value' => true, 'label' => __('database.all_databases')],
                        ['value' => false, 'label' => __('database.specific_databases')],
                    ]" />
                    @if (! $backup->dump_all)
                        <div class="w-full" x-data="{
                            value: @entangle('databasesToBackup'),
                            draft: '',
                            get databases() {
                                return (this.value || '').split(',').map(name => name.trim()).filter(Boolean);
                            },
                            addDatabase() {
                                const names = this.draft.split(',').map(name => name.trim()).filter(Boolean);
                                if (names.length === 0) return;
                                this.value = [...new Set([...this.databases, ...names])].join(',');
                                this.draft = '';
                            },
                            removeDatabase(index) {
                                this.value = this.databases.filter((_, itemIndex) => itemIndex !== index).join(',');
                            },
                        }">
                            <label for="{{ $this->getId() }}-databases-to-back-up" class="mb-1.5 block text-sm font-medium">{{ __('database.databases_to_back_up') }}</label>
                            <div class="chip-input">
                                <template x-for="(database, index) in databases" :key="database">
                                    <span class="chip font-mono">
                                        <span x-text="database"></span>
                                        <button type="button" @click="removeDatabase(index)"
                                            class="chip-remove"
                                            :aria-label="@js(__('database.remove_name')).replace(':name', database)">
                                            <x-reicon name="x" class="size-3" />
                                        </button>
                                    </span>
                                </template>
                                <input id="{{ $this->getId() }}-databases-to-back-up" x-model="draft" @keydown.enter.prevent="addDatabase()"
                                    @keydown="if ($event.key === ',') { $event.preventDefault(); addDatabase(); }"
                                    @blur="addDatabase()" type="text"
                                    placeholder="{{ __('database.type_a_database_and_press_enter') }}" />
                            </div>
                            <p class="mt-1.5 text-xs text-neutral-500 dark:text-fg-dim">
                                @if ($isServiceSqlDatabase)
                                    {{ __('database.add_one_or_more_database_names') }}
                                @else
                                    {{ __('database.add_one_or_more_database_names_leave') }}
                                @endif
                            </p>
                        </div>
                    @endif
                </div>
            @elseif ($backup->database_type === 'App\Models\StandaloneMongodb')
                <x-forms.input :label="__('database.databases_to_include')"
                    :helper="__('database.use_database_collection1_collection2_database2_to')"
                    id="databasesToBackup" />
            @elseif ($backup->database_type === 'App\Models\StandaloneClickhouse')
                <x-forms.input :label="__('database.databases_to_back_up')"
                    :helper="__('database.comma_separated_database_names_leave_empty')"
                    id="databasesToBackup" />
            @elseif ($backup->database_type === 'App\Models\StandaloneInfluxdb')
                <x-forms.input :label="__('database.bucket_to_back_up')"
                    :helper="__('database.the_influxdb_bucket_name_leave_empty')"
                    id="databasesToBackup" />
            @elseif ($backup->database instanceof \App\Models\ServiceDatabase && str($backup->database->databaseType())->contains('cassandra'))
                <x-forms.input :label="__('database.keyspaces_to_back_up')"
                    :helper="__('database.comma_separated_keyspace_names_leave_empty')"
                    id="databasesToBackup" />
            @elseif ($backup->database_type === 'App\Models\StandaloneSqlite')
                <x-forms.input :label="__('database.database_files_to_back_up')"
                    :helper="__('database.comma_separated_file_names_inside_the')"
                    id="databasesToBackup" />
            @endif

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-forms.input :label="__('common.frequency')" id="frequency" required />
                <x-forms.input :label="__('common.timezone')" id="timezone" disabled
                    :helper="__('database.uses_the_deployment_server_timezone_or')"
                    required />
                <x-forms.input :label="__('common.timeout')" id="timeout" type="number" min="60"
                    :helper="__('database.maximum_runtime_in_seconds_of_the')" required />
                <x-forms.input :label="__('common.missing_backup_alert_after')" id="missingBackupNotificationDays" type="number"
                    min="0" max="365" suffix="days" canGate="manageBackups" :canResource="$backup->database"
                    :helper="__('common.notify_through_backup_failure_channels_after')" required />
            </div>
        </div>
    </x-application.settings-section>

    @include('livewire.project.database.backup-edit.s3')
    @include('livewire.project.database.backup-edit.retention')
</form>
