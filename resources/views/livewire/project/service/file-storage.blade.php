@php
    $kind = $fileStorage->is_directory ? 'directory' : 'file';
    $hasContent = !$fileStorage->is_directory && !$fileStorage->is_host_file;
    $hasPreviewSuffix = $resource instanceof \App\Models\Application && $resource->git_based() && filled($resource->git_repository);
    $canEditSettings = !$isDetachedFromCompose && $hasContent;
    $canConfigureBackup = $fileStorage->is_directory && !$isDetachedFromCompose && $resource instanceof \App\Models\Application;
    $canDelete = $isDetachedFromCompose || !$isReadOnly;
    $keepsHostPath = !$isDetachedFromCompose && filled($fileStorage->variable_fs_path);
    $newHostPath = $keepsHostPath ? $fileStorage->variableHostPath() : null;
    $confirmationLabel = 'Please confirm the execution of the actions by entering the Filepath below';
    $displaySourcePath = $fileStorage->fs_path;
    foreach (rescue(fn () => $fileStorage->contentBaseDirectories(), [], false) as $directory) {
        if (str_starts_with($fileStorage->fs_path, rtrim($directory, '/') . '/')) {
            $displaySourcePath = '.' . substr($fileStorage->fs_path, strlen(rtrim($directory, '/')));
            break;
        }
    }
    $hasStatus = $isDetachedFromCompose || $fileStorage->is_host_file || $fileStorage->is_too_large || $isReadOnly
        || $fileStorage->is_based_on_git || $hasEnabledBackup || $keepsHostPath;
@endphp

<div class="env-table-item">
    <x-modal-input :title="$fileStorage->mount_path" :subtitle="$fileStorage->fs_path" :wireIgnore="false"
        :closeEvent="false" :contentClicks="$canEditSettings" isLarge>
        <x-slot:content>
            <div @class([
                'data-table-row text-[13px] text-neutral-700 dark:text-fg-dim',
                $hasPreviewSuffix ? 'file-mounts-table-grid-with-pr' : 'file-mounts-table-grid',
                'cursor-pointer' => $canEditSettings,
            ])>
                <div class="min-w-0">
                    <span class="volumes-mobile-label volumes-field-label">{{ __('common.source_path') }}</span>
                    <span class="block min-w-0 truncate text-[13px] font-medium text-neutral-950 dark:text-fg"
                        title="{{ $fileStorage->fs_path }}">{{ $displaySourcePath }}</span>
                </div>
                <div class="min-w-0">
                    <span class="volumes-mobile-label volumes-field-label">{{ __('common.destination_path') }}</span>
                    <span class="block min-w-0 truncate text-[13px] text-neutral-950 dark:text-fg"
                        title="{{ $fileStorage->mount_path }}">{{ $fileStorage->mount_path }}</span>
                </div>
                @if ($hasPreviewSuffix)
                    <div class="volumes-col-pr min-w-0" @click.stop>
                        <span class="volumes-mobile-label volumes-field-label">{{ __('common.pr_suffix') }}</span>
                        @if ($isDetachedFromCompose || !auth()->user()?->can('update', $resource))
                            <span>{{ $isPreviewSuffixEnabled ? 'Add suffix' : 'Share path' }}</span>
                        @else
                            <x-forms.listbox id="isPreviewSuffixEnabled" htmlId="{{ $this->getId() }}-isPreviewSuffixEnabled" portal onChange="instantSave" :options="[
                                ['value' => true, 'label' => 'Add suffix'],
                                ['value' => false, 'label' => 'Share path'],
                            ]" />
                        @endif
                    </div>
                @endif
                <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                    @unless ($hasStatus)
                        <span class="data-table-cell-dash">-</span>
                    @endunless
                    @if ($isDetachedFromCompose)
                        <span class="table-badge table-badge-warning"
                            data-tooltip="The Docker Compose file does not mount this {{ $kind }} anymore. You can delete its Coolify record. The {{ $kind }} stays on the server."
                            data-tooltip-wrap>{{ __('service.not_in_compose') }}</span>
                    @endif
                    @if ($fileStorage->is_host_file)
                        <span class="table-badge"
                            data-tooltip="Coolify does not create, edit, load, chmod, or delete the source file."
                            data-tooltip-wrap>{{ __('service.host_file') }}</span>
                    @elseif ($fileStorage->is_too_large)
                        <span class="table-badge table-badge-warning"
                            data-tooltip="The file on the server is larger than 5 MB. Edit it on the server."
                            data-tooltip-wrap>{{ __('service.too_large') }}</span>
                    @elseif ($isReadOnly && !$isDetachedFromCompose)
                        <span class="table-badge" data-tooltip="The Compose file mounts this {{ $kind }} as read-only."
                            data-tooltip-wrap>{{ __('service.read_only') }}</span>
                    @endif
                    @if ($fileStorage->is_based_on_git)
                        <span class="table-badge" data-tooltip="Coolify refreshes this file from the Git repository at each deployment."
                            data-tooltip-wrap>{{ __('service.from_git') }}</span>
                    @endif
                    @if ($hasEnabledBackup)
                        @if ($backupUrl)
                            <a href="{{ $backupUrl }}" @click.stop
                                class="table-badge table-badge-success underline-offset-2 hover:underline">{{ __('common.backup') }}</a>
                        @else
                            <span class="table-badge table-badge-success">{{ __('common.backup') }}</span>
                        @endif
                    @endif
                    @if ($keepsHostPath)
                        <span class="table-badge table-badge-warning"
                            data-tooltip="This {{ $kind }} keeps the host path {{ $fileStorage->fs_path }}, so its data does not move. Its Compose source {{ $fileStorage->variable_fs_path }} {{ $newHostPath ? 'now gives ' . $newHostPath : 'can give another path, which Docker Compose resolves at the next deployment' }}. Use the new path in the actions menu switches to it."
                            data-tooltip-wrap>{{ __('service.kept_path') }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-end" @click.stop>
                    @can('update', $resource)
                        <x-table.row-actions :label="__('common.storage_actions')">
                            @if ($canEditSettings)
                                <x-table.row-action @click="modalOpen = true">{{ __('common.edit') }}</x-table.row-action>
                            @endif
                            @if ($hasContent)
                                <x-table.row-action wire:click="loadStorageOnServer">{{ __('service.load_from_server') }}</x-table.row-action>
                            @endif
                            @if ($keepsHostPath)
                                <x-modal-confirmation buttonFullWidth :ignoreWire="false" :title="__('service.use_the_new_path_2')" submitAction="useVariablePath"
                                    :confirmWithText="false" :confirmWithPassword="false"
                                    warningMessage="Coolify does not copy, move, or delete the data at the old path."
                                    :actions="[
                                        'From the next deployment, the storage mounts ' . ($newHostPath ?? $fileStorage->variable_fs_path) . '.',
                                        'The data stays at ' . $fileStorage->fs_path . '. Copy it to the new path before you deploy if you need it.',
                                    ]" step2ButtonText="Use the new path">
                                    <x-slot:trigger>
                                        <x-table.row-action>{{ __('service.use_the_new_path') }}</x-table.row-action>
                                    </x-slot:trigger>
                                </x-modal-confirmation>
                            @endif
                            @if (!$isReadOnly && !$fileStorage->is_host_file)
                                @if ($fileStorage->is_directory)
                                    <x-modal-confirmation buttonFullWidth :ignoreWire="false" :title="__('service.confirm_directory_conversion_to_file')"
                                        submitAction="convertToFile" :actions="[
                                            __('service.all_files_in_this_directory_will'),
                                        ]" confirmationText="{{ $fs_path }}"
                                        :confirmationLabel="$confirmationLabel" :shortConfirmationLabel="__('service.filepath')"
                                        :confirmWithPassword="false" step2ButtonText="Convert to file">
                                        <x-slot:trigger>
                                            <x-table.row-action>{{ __('service.convert_to_file') }}</x-table.row-action>
                                        </x-slot:trigger>
                                    </x-modal-confirmation>
                                @elseif (!$fileStorage->is_binary && !$fileStorage->is_too_large)
                                    <x-modal-confirmation buttonFullWidth :ignoreWire="false" :title="__('service.confirm_file_conversion_to_directory')"
                                        submitAction="convertToDirectory" :actions="[
                                            __('service.the_selected_file_will_be_permanently'),
                                        ]" confirmationText="{{ $fs_path }}"
                                        :confirmationLabel="$confirmationLabel" :shortConfirmationLabel="__('service.filepath')"
                                        :confirmWithPassword="false" step2ButtonText="Convert to directory">
                                        <x-slot:trigger>
                                            <x-table.row-action>{{ __('service.convert_to_directory') }}</x-table.row-action>
                                        </x-slot:trigger>
                                    </x-modal-confirmation>
                                @endif
                            @endif
                            @if ($canConfigureBackup)
                                <x-modal-input isFullWidth :title="__('service.configure_directory_backup')" :wireIgnore="false" :closeEvent="false">
                                    <x-slot:content>
                                        <x-table.row-action>{{ __('common.configure_backup') }}</x-table.row-action>
                                    </x-slot:content>
                                    <livewire:project.application.backup.create :application="$resource"
                                        :selected-target-key="'directory:' . $fileStorage->id"
                                        wire:key="configure-directory-backup-{{ $fileStorage->id }}" />
                                </x-modal-input>
                            @endif
                            @if ($canDelete)
                                <x-slot:danger>
                                    <x-modal-confirmation buttonFullWidth :ignoreWire="false"
                                        :title="$isDetachedFromCompose ? 'Delete the Storage Record?' : 'Confirm ' . ucfirst($kind) . ' Deletion?'"
                                        submitAction="delete" :checkboxes="$deletionCheckboxes" :actions="$deletionActions"
                                        confirmationText="{{ $fs_path }}" :confirmationLabel="$confirmationLabel"
                                        :shortConfirmationLabel="__('service.filepath')">
                                        <x-slot:trigger>
                                            <x-table.row-action>{{ $isDetachedFromCompose ? 'Delete record' : 'Delete' }}</x-table.row-action>
                                        </x-slot:trigger>
                                    </x-modal-confirmation>
                                </x-slot:danger>
                            @endif
                        </x-table.row-actions>
                    @endcan
                </div>
            </div>
        </x-slot:content>

        @if ($canEditSettings)
            <form wire:submit="submit" class="application-settings-form flex flex-col gap-4">
                @if ($hasContent)
                    @if (data_get($resource, 'settings.is_preserve_repository_enabled'))
                        <div class="w-full sm:w-96">
                            @can('update', $resource)
                                <x-forms.checkbox instantSave :label="__('service.is_this_based_on_the_git')"
                                    id="isBasedOnGit" :disabled="$isReadOnly"></x-forms.checkbox>
                            @else
                                <x-forms.checkbox disabled :label="__('service.is_this_based_on_the_git')"
                                    id="isBasedOnGit"></x-forms.checkbox>
                            @endcan
                        </div>
                    @endif
                    @can('update', $resource)
                        @if ($fileStorage->is_too_large)
                            <x-callout type="warning" :title="__('service.file_too_large')">
                                {{ __('service.the_file_on_the_server_is') }}
                            </x-callout>
                        @else
                            <x-forms.textarea
                                label="{{ $fileStorage->is_based_on_git ? __('service.content_refreshed_after_a_successful_deployment') : __('common.content') }}"
                                :helper="__('service.the_content_shown_may_be_outdated')"
                                rows="14" id="content" :useMonacoEditor="$isYamlFile" monacoEditorLanguage="yaml"
                                :disabled="$isReadOnly"
                                readonly="{{ $fileStorage->is_based_on_git || $fileStorage->is_binary }}"></x-forms.textarea>
                        @endif
                    @else
                        <x-callout type="info" :title="__('common.hidden_only_admins_can_view')">
                            {{ __('service.the_file_content_can_contain_secrets') }}
                        </x-callout>
                    @endcan
                @endif
            </form>
            @if ($hasContent)
                @can('update', $resource)
                    <x-slot:footer>
                        <x-forms.button type="button" wire:click="loadStorageOnServer">{{ __('service.load_from_server') }}</x-forms.button>
                        @if (!$isReadOnly && !$fileStorage->is_based_on_git && !$fileStorage->is_binary && !$fileStorage->is_too_large)
                            <x-forms.button type="button" wire:click="submit" isHighlighted>{{ __('common.save') }}</x-forms.button>
                        @endif
                    </x-slot:footer>
                @endcan
            @endif
        @endif
    </x-modal-input>
</div>
