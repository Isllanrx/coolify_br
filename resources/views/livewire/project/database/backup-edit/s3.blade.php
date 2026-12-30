@if ($availableS3Storages->isEmpty())
    <x-application.settings-section :title="__('common.s3_storage')"
        :description="__('database.send_backup_archives_to_a_validated')" flush>
        <x-empty :title="__('common.no_validated_s3_storage')"
            :description="__('common.add_and_validate_an_s3_storage')"
            icon-name="storages">
            <x-slot:contents>
                <a class="button" {{ wireNavigate() }} href="{{ route('storage.index') }}">{{ __('common.open_s3_storage') }}</a>
            </x-slot:contents>
        </x-empty>
    </x-application.settings-section>
@else
    <x-application.settings-section :title="__('common.s3_storage')"
        :description="__('database.choose_where_remote_backups_are_stored')">
        <x-slot:actions>
            @if (! $saveS3)
                <x-forms.button type="button" wire:click="toggleS3" wire:loading.attr="disabled"
                    wire:target="toggleS3" isHighlighted>{{ __('common.enable_s3') }}</x-forms.button>
            @else
                <x-forms.button type="button" wire:click="toggleS3" wire:loading.attr="disabled"
                    wire:target="toggleS3">{{ __('common.disable_s3') }}</x-forms.button>
            @endif
        </x-slot:actions>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-forms.listbox id="s3StorageIds" :label="__('common.s3_storages')" multiple live portal
                :helper="__('common.each_backup_is_uploaded_to_every')" :placeholder="__('common.select_s3_storages')"
                :options="$availableS3Storages->map(fn ($storage) => [
                    'value' => $storage->id,
                    'label' => $storage->name.($storage->is_usable ? '' : ' (unavailable)'),
                ])->all()" />
            <x-forms.listbox id="disableLocalBackup" :label="__('common.local_copy')" portal :disabled="! $saveS3"
                :options="[
                    ['value' => false, 'label' => __('common.keep_local_backup')],
                    ['value' => true, 'label' => __('common.delete_after_s3_upload')],
                ]" />
        </div>
    </x-application.settings-section>
@endif
