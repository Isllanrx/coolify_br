<form class="application-settings-form flex w-full flex-col gap-4" wire:submit="submit">
    @if ($service || $application)
        <x-forms.listbox id="selectedDatabaseUuid" htmlId="{{ $this->getId() }}-selectedDatabaseUuid" :label="__('common.database')" :options="$databaseOptions"
            empty-text="No databases in this {{ $service ? 'service' : 'application' }} support scheduled backups." required />
        @error('selectedDatabaseUuid')
            <p class="text-xs text-error">{{ $message }}</p>
        @enderror
    @endif
    <x-forms.input :placeholder="__('common.0_0_or_daily')" id="frequency"
        :helper="__('database.you_can_use_every_minute_hourly')" :label="__('common.frequency')"
        required />
    <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
        <x-forms.button type="submit" @click="modalOpen=false" isHighlighted>
            {{ __('database.add_schedule') }}
        </x-forms.button>
    </div>
</form>
