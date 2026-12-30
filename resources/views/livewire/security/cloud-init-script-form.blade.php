<form wire:submit="save" class="application-settings-form flex w-full flex-col gap-4">
    <x-forms.input id="name" :label="__('common.script_name')" :helper="__('security.a_recognizable_name_for_this_reusable')" required />
    <x-forms.textarea id="script" :label="__('security.script_content')" rows="12" monospace
        :helper="__('security.cloud_config_yaml_or_another_script')" required />
    <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
        <button type="submit"
            class="button button-highlighted">
            {{ $scriptId ? __('security.update_script') : __('security.create_script') }}
        </button>
    </div>
</form>
