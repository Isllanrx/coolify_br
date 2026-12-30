<form wire:submit="submit" class="application-settings-form flex flex-col gap-4 px-4 py-4">
    <x-unsaved-bar action="submit" />
    <div class="flex items-end gap-2">
        <x-forms.input id="filename" :label="__('common.filename')" />
        <x-modal-confirmation :title="__('database.delete_initialization_script')" :buttonTitle="__('common.delete')" isErrorButton
            submitAction="delete" :actions="[
                __('database.permanently_delete_this_initialization_script_from'),
                __('database.redeployments_that_depend_on_this_script'),
            ]" confirmationText="{{ $filename }}"
            confirmationLabel="Enter the initialization script name to confirm."
            :shortConfirmationLabel="__('common.script_name')" :confirmWithPassword="false"
            step2ButtonText="Permanently delete" />
    </div>
    <x-forms.textarea id="content" :label="__('common.content')" rows="12" />
</form>
