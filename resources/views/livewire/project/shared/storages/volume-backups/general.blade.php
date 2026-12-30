<form wire:submit="save" class="application-settings-form flex flex-col gap-6">
    <x-unsaved-bar action="save" />

    <x-application.settings-section :title="__('common.backup_schedule')"
        :description="__('project.choose_when_this_storage_is_archived')">
        <x-slot:actions>
            {{-- Below xl the header bar is hidden, so keep the buttons here. --}}
            <div @class(['flex items-center gap-2', 'xl:hidden' => $actionsInHeader && $backup])>
                @if (!$enabled)
                    <x-forms.button type="button" wire:click="toggleEnabled" wire:loading.attr="disabled"
                        wire:target="toggleEnabled" isHighlighted>{{ __('common.enable_backup') }}</x-forms.button>
                @else
                    <x-forms.button type="button" wire:click="toggleEnabled" wire:loading.attr="disabled"
                        wire:target="toggleEnabled">{{ __('common.disable_backup') }}</x-forms.button>
                @endif
                <x-forms.button type="button" wire:click="backupNow">{{ __('common.back_up_now') }}</x-forms.button>
            </div>
        </x-slot:actions>

        <div class="mb-4 flex items-center justify-between gap-3 rounded-lg bg-neutral-50 px-3 py-2.5 ring-1 ring-neutral-200 dark:bg-white/[0.05] dark:ring-white/[0.07]">
            <span class="text-[12px] text-neutral-500 dark:text-fg-dim">
                {{ $backup?->targetType() ?? ($storage instanceof \App\Models\LocalFileVolume ? __('common.directory') : __('common.volume')) }}
            </span>
            <span class="truncate text-[12px] font-medium text-neutral-900 dark:text-fg">
                {{ $backup?->targetName() ?? ($storage instanceof \App\Models\LocalFileVolume ? $storage->fs_path : $storage->name) }}
            </span>
        </div>

        <x-callout type="warning" :title="__('project.file_level_consistency')">
            {{ __('project.archives_created_while_the_application_writes') }}
            <div class="mt-4">
                <x-forms.listbox id="stopDuringBackup" :label="__('project.archive_behavior')" live onChange="instantSave"
                    :options="[
                        ['value' => false, 'label' => __('project.keep_containers_running')],
                        ['value' => true, 'label' => __('project.stop_containers_during_archive')],
                    ]" />
            </div>
        </x-callout>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <x-forms.input id="frequency" :label="__('common.frequency')" required
                :helper="__('common.use_every_minute_hourly_daily_weekly')" />
            <x-forms.input id="timezone" :label="__('common.timezone')" disabled
                :helper="__('project.uses_the_backup_server_timezone_or')" required />
            <x-forms.input id="timeout" type="number" min="60" max="36000" :label="__('common.timeout')"
                :helper="__('project.maximum_backup_runtime_in_seconds')" required />
            <x-forms.input :label="__('common.missing_backup_alert_after')" id="missingBackupNotificationDays" type="number"
                min="0" max="365" suffix="days"
                :helper="__('common.notify_through_backup_failure_channels_after')" required />
        </div>
    </x-application.settings-section>

    @include('livewire.project.shared.storages.volume-backups.s3')
    @include('livewire.project.shared.storages.volume-backups.retention')
</form>
