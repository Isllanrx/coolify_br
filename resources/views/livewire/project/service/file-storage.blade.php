<div>
    <div class="flex flex-col gap-4">
        @if ($fileStorage->is_too_large)
            <x-callout type="warning" :title="__('service.file_too_large')">
                {{ __('service.file_on_server_exceeds_5_mb') }}
            </x-callout>
        @elseif ($fileStorage->is_host_file)
            <x-callout type="info" :title="__('service.host_managed_file')">
                {{ __('service.this_host_file_mount_is_bind') }}
            </x-callout>
        @elseif ($isReadOnly)
            <x-callout type="info" :title="__('service.read_only_mount')">
                @if ($fileStorage->is_directory)
                    {{ __('service.this_directory_is_mounted_as_read') }}
                @else
                    {{ __('service.this_file_is_mounted_as_read') }}
                @endif
            </x-callout>
        @endif
        <div class="flex flex-col justify-center text-sm select-text">
            <div class="grid gap-4 md:grid-cols-2">
                <x-forms.input :label="__('common.source_path')" :value="$fileStorage->fs_path" readonly>
                    <x-slot:labelSuffix>
                        @if ($hasEnabledBackup)
                            <x-status-badge :as="$backupUrl ? 'a' : 'span'" :href="$backupUrl"
                                status="Backup enabled" type="success"
                                :class="$backupUrl ? 'cursor-pointer underline' : null" />
                        @endif
                    </x-slot:labelSuffix>
                </x-forms.input>
                <x-forms.input :label="__('common.destination_path')" :value="$fileStorage->mount_path" readonly />
            </div>
        </div>
        @if (filled($fileStorage->variable_fs_path))
            <x-callout type="warning" :title="__('service.saved_host_path')">
                This storage keeps its saved host path, so its data does not move. The variable in the Compose file
                gives <span class="font-mono">{{ $fileStorage->variable_fs_path }}</span>.
                @can('update', $resource)
                    <div class="pt-2">
                        <x-modal-confirmation :title="__('service.use_the_variable_path_2')" :buttonTitle="__('service.use_the_variable_path')"
                            submitAction="useVariablePath" :confirmWithText="false" :confirmWithPassword="false"
                            warningMessage="The data stays at the saved host path. Coolify does not copy or delete it."
                            :actions="[
                                'From the next deployment, the storage mounts ' . $fileStorage->variable_fs_path . '.',
                                'Coolify does not move the data from ' . $fileStorage->fs_path . '. Copy it yourself if you need it.',
                            ]" step2ButtonText="Use the variable path" />
                    </div>
                @endcan
            </x-callout>
        @endif
        @if ($resource instanceof \App\Models\Application && $resource->git_based())
            @can('update', $resource)
                <div class="w-full sm:w-96">
                    <x-forms.listbox id="isPreviewSuffixEnabled" htmlId="{{ $this->getId() }}-isPreviewSuffixEnabled" :label="__('service.pr_deployment_suffix')"
                        :helper="__('service.choose_whether_preview_deployments_receive_an')"
                        onChange="instantSave" :options="[
                            ['value' => true, 'label' => __('project.add_suffix')],
                            ['value' => false, 'label' => __('service.share_path')],
                        ]" />
                </div>
            @endcan
        @endif
        <form wire:submit='submit' class="flex flex-col gap-4">
            <x-unsaved-bar action="submit" />
            @can('update', $resource)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($fileStorage->is_host_file)
                        @if (!$isReadOnly)
                            <x-modal-confirmation :ignoreWire="false" :title="__('service.confirm_host_file_mount_removal')"
                                :buttonTitle="__('common.delete')" isErrorButton submitAction="delete" :checkboxes="$deletionCheckboxes"
                                :actions="$deletionActions"
                                confirmationText="{{ $fs_path }}"
                                confirmationLabel="Please confirm the execution of the actions by entering the Filepath below"
                                :shortConfirmationLabel="__('service.filepath')" />
                        @endif
                    @elseif ($fileStorage->is_directory)
                        <x-modal-confirmation :ignoreWire="false" :title="__('service.confirm_directory_conversion_to_file')"
                            :buttonTitle="__('service.convert_to_file')" submitAction="convertToFile" :actions="[
                                __('service.all_files_in_this_directory_will'),
                            ]"
                            confirmationText="{{ $fs_path }}"
                            confirmationLabel="Please confirm the execution of the actions by entering the Filepath below"
                            :shortConfirmationLabel="__('service.filepath')" :confirmWithPassword="false" step2ButtonText="Convert to file" />
                        @if ($resource instanceof \App\Models\Application && !$isReadOnly)
                            <x-modal-input :buttonTitle="__('service.configure_backup')" :title="__('service.configure_directory_backup')"
                                :wireIgnore="false">
                                <livewire:project.application.backup.create :application="$resource"
                                    :selected-target-key="'directory:' . $fileStorage->id"
                                    wire:key="configure-directory-backup-{{ $fileStorage->id }}" />
                            </x-modal-input>
                        @endif
                        @if (!$isReadOnly)
                            <x-modal-confirmation :ignoreWire="false" :title="__('service.confirm_directory_deletion')" :buttonTitle="__('common.delete')"
                                isErrorButton submitAction="delete" :checkboxes="$deletionCheckboxes" :actions="$deletionActions"
                                confirmationText="{{ $fs_path }}"
                                confirmationLabel="Please confirm the execution of the actions by entering the Filepath below"
                                :shortConfirmationLabel="__('service.filepath')" />
                        @endif
                    @else
                        @if (!$fileStorage->is_binary && !$fileStorage->is_too_large)
                            <x-modal-confirmation :ignoreWire="false" :title="__('service.confirm_file_conversion_to_directory')"
                                :buttonTitle="__('service.convert_to_directory')" submitAction="convertToDirectory" :actions="[
                                    __('service.the_selected_file_will_be_permanently'),
                                ]"
                                confirmationText="{{ $fs_path }}"
                                confirmationLabel="Please confirm the execution of the actions by entering the Filepath below"
                                :shortConfirmationLabel="__('service.filepath')" :confirmWithPassword="false"
                                step2ButtonText="Convert to directory" />
                        @endif
                        <x-forms.button type="button" wire:click="loadStorageOnServer">{{ __('service.load_from_server') }}</x-forms.button>
                        @if (!$isReadOnly)
                            <x-modal-confirmation :ignoreWire="false" :title="__('service.confirm_file_deletion')" :buttonTitle="__('common.delete')"
                                isErrorButton submitAction="delete" :checkboxes="$deletionCheckboxes" :actions="$deletionActions"
                                confirmationText="{{ $fs_path }}"
                                confirmationLabel="Please confirm the execution of the actions by entering the Filepath below"
                                :shortConfirmationLabel="__('service.filepath')" />
                        @endif
                    @endif
                </div>
            @endcan
            @if (!$isReadOnly)
                @if (!$fileStorage->is_directory && !$fileStorage->is_host_file)
                    @can('update', $resource)
                        @if (data_get($resource, 'settings.is_preserve_repository_enabled'))
                            <div class="w-full sm:w-96">
                                <x-forms.checkbox instantSave :label="__('service.is_this_based_on_the_git')"
                                    id="isBasedOnGit"></x-forms.checkbox>
                            </div>
                        @endif
                        <x-forms.textarea
                            label="{{ $fileStorage->is_based_on_git ? __('service.content_refreshed_after_a_successful_deployment') : __('common.content') }}"
                            :helper="__('service.the_content_shown_may_be_outdated')"
                            rows="20" id="content" :useMonacoEditor="$isYamlFile" monacoEditorLanguage="yaml"
                            readonly="{{ $fileStorage->is_based_on_git || $fileStorage->is_binary || $fileStorage->is_too_large }}"></x-forms.textarea>
                    @else
                        @if (data_get($resource, 'settings.is_preserve_repository_enabled'))
                            <div class="w-full sm:w-96">
                                <x-forms.checkbox disabled :label="__('service.is_this_based_on_the_git')"
                                    id="isBasedOnGit"></x-forms.checkbox>
                            </div>
                        @endif
                        <x-callout type="info" :title="__('common.hidden_only_admins_can_view')">
                            {{ __('service.the_file_content_can_contain_secrets') }}
                        </x-callout>
                    @endcan
                @endif
            @else
                {{-- Read-only view --}}
                @if (!$fileStorage->is_directory && !$fileStorage->is_host_file)
                    @if (data_get($resource, 'settings.is_preserve_repository_enabled'))
                        <div class="w-full sm:w-96">
                            <x-forms.checkbox disabled :label="__('service.is_this_based_on_the_git')"
                                id="isBasedOnGit"></x-forms.checkbox>
                        </div>
                    @endif
                    @can('update', $resource)
                        <x-forms.textarea
                            label="{{ $fileStorage->is_based_on_git ? __('service.content_refreshed_after_a_successful_deployment') : __('common.content') }}"
                            :helper="__('service.the_content_shown_may_be_outdated')"
                            rows="20" id="content" :useMonacoEditor="$isYamlFile" monacoEditorLanguage="yaml" disabled></x-forms.textarea>
                    @else
                        <x-callout type="info" :title="__('common.hidden_only_admins_can_view')">
                            {{ __('service.the_file_content_can_contain_secrets') }}
                        </x-callout>
                    @endcan
                @endif
            @endif
        </form>
        @if ($isReadOnly && $fileStorage->is_directory && $resource instanceof \App\Models\Application)
            @can('update', $resource)
                <div>
                    <x-modal-input :buttonTitle="__('service.configure_backup')" :title="__('service.configure_directory_backup')" :wireIgnore="false">
                        <livewire:project.application.backup.create :application="$resource"
                            :selected-target-key="'directory:' . $fileStorage->id"
                            wire:key="configure-readonly-directory-backup-{{ $fileStorage->id }}" />
                    </x-modal-input>
                </div>
            @endcan
        @endif
    </div>
</div>
