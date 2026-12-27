<div>
    <x-forms.button type="button" wire:click="backupNow"
        :disabled="! str($status)->startsWith('running')"
        :tooltip="! str($status)->startsWith('running') ? 'The database must be running to start a backup.' : null">{{ __('common.back_up_now') }}</x-forms.button>
</div>
