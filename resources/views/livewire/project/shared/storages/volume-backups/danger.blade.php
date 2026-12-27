<div class="application-settings-form">
    <x-application.settings-section :title="__('common.delete_backup_schedule')"
        :description="__('project.permanently_delete_this_schedule_and_optionally')"
        class="danger-section">
        <x-danger-zone :title="__('common.this_action_cannot_be_undone')">
            <p>{{ __('common.you_can_select_which_backup_archives') }}</p>
            <x-slot:action>
            @if ($backup)
                <x-modal-confirmation :title="__('project.delete_backup_schedule')" isErrorButton submitAction="delete"
                    :checkboxes="$deleteScheduleCheckboxes"
                    :actions="[__('project.delete_the_selected_backup_schedule')]"
                    confirmationText="{{ $backup->targetName() }}"
                    confirmationLabel="Enter the {{ $backup->targetType() }} identifier to confirm."
                    shortConfirmationLabel="{{ $backup->targetType() }} identifier">
                    <x-slot:trigger>
                        <x-forms.button isError>{{ __('common.delete_schedule') }}</x-forms.button>
                    </x-slot:trigger>
                </x-modal-confirmation>
            @endif
            </x-slot:action>
        </x-danger-zone>
    </x-application.settings-section>
</div>
