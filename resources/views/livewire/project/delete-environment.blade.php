<x-modal-confirmation :title="__('project.confirm_environment_deletion')" :buttonTitle="__('common.delete')" isErrorButton
    submitAction="delete" :actions="[__('project.this_will_delete_the_selected_environment')]"
    confirmationLabel="Please confirm the execution of the actions by entering the Environment Name below"
    :shortConfirmationLabel="__('project.environment_name')" confirmationText="{{ $environmentName }}" :confirmWithPassword="false"
    step2ButtonText="Permanently Delete" />
