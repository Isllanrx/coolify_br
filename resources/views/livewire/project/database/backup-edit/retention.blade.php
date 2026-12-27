<x-application.settings-section :title="__('common.retention')"
    :description="__('database.the_first_reached_limit_removes_the')">
    <div class="space-y-6">
        <div>
            <h4 class="mb-2 text-xs! font-medium! text-neutral-500! dark:text-fg-dim!">{{ __('common.local_backups') }}</h4>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-forms.input :label="__('common.backups_to_keep')" id="databaseBackupRetentionAmountLocally"
                    type="number" min="0" :helper="__('database.maximum_number_of_recent_local_backups')" required />
                <x-forms.input :label="__('common.days_to_keep')" id="databaseBackupRetentionDaysLocally"
                    type="number" min="0" :helper="__('database.remove_local_backups_older_than_this')" required />
                <x-forms.input :label="__('common.maximum_storage_gb')"
                    id="databaseBackupRetentionMaxStorageLocally" type="number" min="0" step="any"
                    :helper="__('database.remove_oldest_local_backups_after_the')" required />
            </div>
        </div>

        <div>
            <h4 class="mb-2 text-xs! font-medium! text-neutral-500! dark:text-fg-dim!">{{ __('common.s3_backups') }}</h4>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-forms.input :label="__('common.backups_to_keep')" id="databaseBackupRetentionAmountS3"
                    type="number" min="0" :helper="__('database.maximum_number_of_recent_s3_backups')" required />
                <x-forms.input :label="__('common.days_to_keep')" id="databaseBackupRetentionDaysS3"
                    type="number" min="0" :helper="__('database.remove_s3_backups_older_than_this')" required />
                <x-forms.input :label="__('common.maximum_storage_gb')" id="databaseBackupRetentionMaxStorageS3"
                    type="number" min="0" step="any"
                    :helper="__('database.remove_oldest_s3_backups_after_the')" required />
            </div>
        </div>
    </div>
</x-application.settings-section>
