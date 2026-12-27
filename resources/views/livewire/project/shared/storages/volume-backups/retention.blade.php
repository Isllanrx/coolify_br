<x-application.settings-section :title="__('common.retention')"
    :description="__('project.the_first_reached_limit_removes_the')">
    <div>
        <h3 class="mb-3 text-sm font-semibold text-black dark:text-fg">{{ __('common.local_backups') }}</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-forms.input :label="__('common.backups_to_keep')" id="retentionAmountLocally" type="number"
                min="0" canGate="manageBackups" :canResource="$resource"
                :helper="__('project.maximum_number_of_recent_local_backups')" required />
            <x-forms.input :label="__('common.days_to_keep')" id="retentionDaysLocally" type="number"
                min="0" canGate="manageBackups" :canResource="$resource"
                :helper="__('project.remove_local_backups_older_than_this')" required />
            <x-forms.input :label="__('common.maximum_storage_gb')" id="retentionMaxStorageLocally" type="number"
                min="0" step="any" canGate="manageBackups" :canResource="$resource"
                :helper="__('project.remove_the_oldest_local_backups_after')" required />
        </div>
    </div>

    <div class="mt-6 border-t border-neutral-200 pt-6 dark:border-white/[0.06]">
        <h3 class="mb-3 text-sm font-semibold text-black dark:text-fg">{{ __('common.s3_backups') }}</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-forms.input :label="__('common.backups_to_keep')" id="retentionAmountS3" type="number" min="0"
                canGate="manageBackups" :canResource="$resource" :helper="__('project.maximum_number_of_recent_s3_backups')" required />
            <x-forms.input :label="__('common.days_to_keep')" id="retentionDaysS3" type="number" min="0"
                canGate="manageBackups" :canResource="$resource"
                :helper="__('project.remove_s3_backups_older_than_this')" required />
            <x-forms.input :label="__('common.maximum_storage_gb')" id="retentionMaxStorageS3" type="number"
                min="0" step="any" canGate="manageBackups" :canResource="$resource"
                :helper="__('project.remove_the_oldest_s3_backups_after')" required />
        </div>
    </div>
</x-application.settings-section>
