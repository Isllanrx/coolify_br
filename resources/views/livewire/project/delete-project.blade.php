<x-modal-confirmation :title="__('project.confirm_project_deletion')" :buttonTitle="__('project.delete_project')" isErrorButton submitAction="delete"
    :actions="[
        __('project.this_will_delete_the_selected_project'),
        __('project.all_environments_inside_the_project_will'),
    ]" confirmationLabel="Please confirm the execution of the actions by entering the Project Name below"
    :shortConfirmationLabel="__('project.project_name')" confirmationText="{{ $projectName }}" :confirmWithPassword="false"
    step2ButtonText="Permanently Delete" />
