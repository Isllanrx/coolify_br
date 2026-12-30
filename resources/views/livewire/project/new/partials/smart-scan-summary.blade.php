{{--
    Smart Scan result inside the build configuration, as a compact divided list: the build pack,
    the Dockerfile port, and the env file import. The scan button sends the current base directory,
    so the user can scan a subdirectory after changing it.
--}}
@php
    $buildPackLabels = ['dockercompose' => 'Docker Compose', 'dockerfile' => 'Dockerfile'];
    $suggestedFile = match ($suggestedBuildPack) {
        'dockercompose' => $detectedDockerComposeFiles[0] ?? null,
        'dockerfile' => $detectedDockerfiles[0] ?? null,
        default => null,
    };
    $nestedFiles = collect([
        count($detectedDockerfiles) ? count($detectedDockerfiles).' '.Str::plural('Dockerfile', count($detectedDockerfiles)) : null,
        count($detectedDockerComposeFiles) ? count($detectedDockerComposeFiles).' '.(count($detectedDockerComposeFiles) === 1 ? 'arquivo Compose' : 'arquivos Compose') : null,
    ])->filter()->join(' e ');
    $showPort = $detectionRan && $build_pack === 'dockerfile' && in_array($selectedDockerfile, $detectedDockerfiles, true);
@endphp

<div class="overflow-hidden rounded-[10px] border border-neutral-200 dark:border-white/[0.08]">
    <div class="flex min-h-10 items-center justify-between gap-3 border-b border-neutral-200 py-1.5 pr-1.5 pl-4 dark:border-white/[0.08]">
        <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-neutral-400 dark:text-fg-faint">
            {{ __('new_resource.smart_scan') }}
        </p>
        <x-forms.button type="button" wire:click="detectRepository">
            <x-reicon name="search" class="size-3.5" />
            {{ $detectionRan ? __('new_resource.scan_again') : __('new_resource.scan_repository') }}
        </x-forms.button>
    </div>

    <div wire:loading.block wire:target="detectRepository">
        <x-checkpoint-item status="running" :title="__('new_resource.scanning_the_repository')"
            :description="__('new_resource.looking_for_dockerfiles_compose_files_and')" />
    </div>

    <div wire:loading.remove wire:target="detectRepository" class="divide-y divide-neutral-200 dark:divide-white/[0.07]">
        @if (! $detectionRan)
            <x-checkpoint-item icon="search" :title="__('new_resource.not_scanned_yet')"
                :description="__('new_resource.scan_the_repository_to_find_dockerfiles')" />
        @elseif ($detectionFailed)
            <x-checkpoint-item status="error" :title="__('new_resource.could_not_read_the_repository')"
                :description="__('new_resource.check_the_repository_access_and_the')" />
        @elseif ($suggestedBuildPack)
            <x-checkpoint-item status="success"
                title="{{ $build_pack === $suggestedBuildPack ? __('new_resource.label_selected', ['label' => $buildPackLabels[$suggestedBuildPack]]) : __('new_resource.label_suggested', ['label' => $buildPackLabels[$suggestedBuildPack]]) }}"
                :description="__('new_resource.found_suggestedfile_in_the_base_directory', ['suggestedFile' => $suggestedFile])" />
        @elseif ($nestedFiles !== '')
            <x-checkpoint-item icon="brain" :title="__('new_resource.found_nestedfiles_in_subdirectories', ['nestedFiles' => $nestedFiles])" />
        @else
            <x-checkpoint-item icon="brain" :title="__('new_resource.no_dockerfile_or_compose_file_found')"
                :description="__('new_resource.select_the_build_pack_that_fits')" />
        @endif

        @if ($showPort)
            @if ($detectedPort)
                <x-checkpoint-item status="success" :title="__('new_resource.port_detectedport', ['detectedPort' => $detectedPort])"
                    :description="__('new_resource.from_expose_in_selecteddockerfile', ['selectedDockerfile' => $selectedDockerfile])" />
            @else
                <x-checkpoint-item icon="globe" :title="__('new_resource.port_port', ['port' => $port])"
                    :description="__('new_resource.selecteddockerfile_has_no_expose_instruction_so', ['selectedDockerfile' => $selectedDockerfile])" />
            @endif
        @endif

        @if ($detectionRan && count($envExampleVars) > 0)
            <div class="flex items-center justify-between gap-3 pr-4">
                <x-checkpoint-item :status="$envImported ? 'success' : 'idle'" icon="variables"
                    title="{{ $selectedEnvFile }}"
                    description="{{ count($envExampleVars) === 1
                        ? ($envImported ? __('new_resource.count_variable_imported_when_you_continue', ['count' => 1]) : __('new_resource.count_variable', ['count' => 1]))
                        : ($envImported ? __('new_resource.count_variables_imported_when_you_continue', ['count' => count($envExampleVars)]) : __('new_resource.count_variables', ['count' => count($envExampleVars)])) }}" />
                @include('livewire.project.new.partials.env-import-modal')
            </div>
        @endif
    </div>
</div>
