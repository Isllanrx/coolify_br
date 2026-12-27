<div class="application-settings-form">
    <form class="flex flex-col gap-4" wire:submit="createPrivateKey">
        <div class="grid gap-4 lg:grid-cols-2">
            <x-forms.input id="name" :label="__('common.name')" required />
            <x-forms.input id="description" :label="__('common.description')" />
            <div class="lg:col-span-2">
                <x-forms.textarea realtimeValidation id="value" rows="10" monospace
                    :placeholder="__('common.begin_openssh_private_key')" :label="__('common.private_key_2')" required />
            </div>
            <div class="lg:col-span-2">
                <x-forms.input id="publicKey" readonly :label="__('common.public_key')"
                    :helper="__('security.copy_this_value_to_ssh_authorized')" />
            </div>
        </div>
        <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
            <button type="submit"
                class="button button-highlighted">
                {{ __('common.continue') }}
            </button>
        </div>
    </form>
</div>
