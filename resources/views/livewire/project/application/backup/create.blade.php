<form class="application-settings-form flex w-full flex-col gap-4" wire:submit="submit">
    @if ($targets->isEmpty())
        <x-empty size="sm" :title="__('application.no_backup_targets')"
            :description="__('application.add_a_persistent_volume_or_directory')"
            icon-name="storages" />
    @else
        @if ($existingBackupUrl)
            <x-callout type="info" :title="__('application.this_target_already_has_a_backup')">
                {{ __('application.each_volume_or_directory_has_one') }}
                <a class="underline" {{ wireNavigate() }} href="{{ $existingBackupUrl }}">{{ __('application.existing_schedule') }}</a>.
            </x-callout>
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-forms.listbox id="targetKey" htmlId="{{ $this->getId() }}-targetKey" :label="__('common.backup_target')" required :options="$targets->map(fn ($target) => [
                'value' => $target['key'],
                'label' => $target['type'] . ': ' . $target['name'],
            ])->all()" x-bind:disabled="{{ $targetLocked ? 'true' : 'false' }}" />
            <x-forms.input id="frequency" :placeholder="__('application.daily_or_0_0')"
                :helper="__('common.use_every_minute_hourly_daily_weekly')"
                :label="__('common.frequency')" required />
        </div>

        <div class="mt-2 flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
            <x-forms.button type="submit"
                class="button-highlighted">
                {{ $existingBackupUrl ? 'Update schedule' : 'Create schedule' }}
            </x-forms.button>
        </div>
    @endif
</form>
