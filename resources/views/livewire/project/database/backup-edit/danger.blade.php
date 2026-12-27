<div class="application-settings-form">
    <x-application.settings-section :title="__('common.delete_backup_schedule')"
        :description="__('database.permanently_remove_this_schedule_and_optionally')">
        <x-danger-zone :title="__('common.this_action_cannot_be_undone')">
            <p>{{ __('common.you_can_select_which_backup_archives') }}</p>
            <x-slot:action>
        @if ($backup->database_id !== 0)
            <x-modal-confirmation :title="__('database.confirm_backup_schedule_deletion')" isErrorButton submitAction="delete"
                :checkboxes="$checkboxes" :actions="[
                    __('database.the_selected_backup_schedule_will_be'),
                    __('database.scheduled_backups_for_this_database_will'),
                ]"
                confirmationText="{{ $backup->database->name }}"
                confirmationLabel="Enter the database name to confirm deletion."
                :shortConfirmationLabel="__('database.database_name')">
                <x-slot:trigger>
                    <x-forms.button isError>{{ __('common.delete_schedule') }}</x-forms.button>
                </x-slot:trigger>
            </x-modal-confirmation>
        @endif
            </x-slot:action>
        </x-danger-zone>
    </x-application.settings-section>
</div>
