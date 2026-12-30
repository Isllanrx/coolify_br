<div>
    @if ($modalMode)
        <form wire:submit="save" class="flex flex-col gap-4">
            <x-forms.input canGate="update" :canResource="$cloudInitScript" id="name" :label="__('common.script_name')" required />
            <x-forms.textarea canGate="update" :canResource="$cloudInitScript" id="script"
                :label="__('security.script_content')" rows="16" monospace
                :helper="__('security.cloud_config_yaml_or_another_script')" required />
            <div class="flex items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                @can('delete', $cloudInitScript)
                    <x-modal-confirmation :title="__('security.confirm_script_deletion')" isErrorButton :buttonTitle="__('common.delete')"
                        submitAction="delete" :actions="[__('security.this_cloud_init_script_will_be')]"
                        confirmationText="{{ $cloudInitScript->name }}" :confirmWithPassword="false"
                        :step2ButtonText="__('security.delete_script')" />
                @endcan
                <x-forms.button type="submit" isHighlighted>{{ __('common.save_changes_2') }}</x-forms.button>
            </div>
        </form>
    @else
    <x-slot:title>
        {{ $cloudInitScript->name }} | {{ __('security.cloud_init_scripts') }} | Coolify
    </x-slot>

    <x-security.settings-layout>
        <x-slot:actions>
            @can('delete', $cloudInitScript)
                <x-modal-confirmation :title="__('security.confirm_script_deletion')" isErrorButton :buttonTitle="__('common.delete')"
                    submitAction="delete" :actions="[
                        __('security.this_cloud_init_script_will_be'),
                        __('common.this_action_cannot_be_undone'),
                    ]" confirmationText="{{ $cloudInitScript->name }}"
                    :confirmationLabel="__('security.enter_the_script_name_to_confirm')"
                    :shortConfirmationLabel="__('common.script_name')" :confirmWithPassword="false"
                    :step2ButtonText="__('security.delete_script')" />
            @endcan
        </x-slot:actions>


    <form wire:submit="save" class="application-settings-form">
        <x-unsaved-bar action="save" />
        <x-application.settings-section :title="__('common.general')"
            :description="__('security.edit_the_reusable_initialization_script_used')">
            <div class="flex flex-col gap-4">
                <x-forms.input canGate="update" :canResource="$cloudInitScript" id="name"
                    :label="__('common.script_name')" required />
                <x-forms.textarea canGate="update" :canResource="$cloudInitScript" id="script"
                    :label="__('security.script_content')" rows="18" monospace
                    :helper="__('security.cloud_config_yaml_or_another_script')" required />
            </div>
        </x-application.settings-section>
    </form>
    </x-security.settings-layout>
    @endif
</div>
