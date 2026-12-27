@php
    $rowScope = $isSharedVariable ? 'shared' : (data_get($env, 'is_preview') ? 'preview' : 'production');
    $rowScopeLabel = $isSharedVariable ? str($type)->headline() : ($rowScope === 'preview' ? __('project.preview') : __('common.production'));
    $canUpdate = auth()->user()?->can('update', $this->env) ?? false;
    $canDelete = auth()->user()?->can('delete', $this->env) ?? false;
    $canEditValue = $canUpdate && !$isLocked && !$isDisabled && !$isValueHidden;
    $showValueType = !$is_redis_credential && !$isMagicVariable;
    $showInterpolation = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
    $showBuildtime = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
    $showRuntime = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
    $showContainers = !$isSharedVariable && !$isMagicVariable && $this->composeServiceNames !== [];
    $savedContainers = $showContainers ? ($env->compose_services ?? []) : [];
    $staleContainers = $showContainers ? $this->staleComposeServices : [];
    $staleContainersWarning = match (true) {
        $staleContainers === [] => null,
        count($staleContainers) === count($savedContainers) => 'No container gets this variable: '.implode(', ', $staleContainers).' '.(count($staleContainers) === 1 ? 'is' : 'are').' not in the Compose file.',
        default => 'Not used by: '.implode(', ', $staleContainers).' (not in the Compose file).',
    };
    $isSelectable = $selectable && $canUpdate && $showBuildtime && $showRuntime;
@endphp
<div class="env-table-item" data-env-key="{{ $env->key }}"
    @if ($isSharedVariable) :style="`order: ${sharedSort === 'alphabetical' ? {{ $tableAlphabeticalOrder }} : {{ $tableCreationOrder }}}`" @endif
    x-show="(typeof envFilter === 'undefined' || envFilter === 'all' || envFilter === '{{ $rowScope }}')
        && (typeof sharedSearch === 'undefined' || @js(mb_strtolower($env->key . ' ' . ($comment ?? '') . ' ' . $rowScopeLabel)).includes(sharedSearch.trim().toLowerCase()))">
    <div class="data-table-row {{ $isSharedVariable ? 'env-table-grid-shared' : 'env-table-grid' }} {{ ! $isSharedVariable && ! $showEnvironmentType ? 'env-table-grid-no-type' : '' }} {{ $selectable ? 'env-table-grid-selectable' : '' }}">
        @if ($selectable)
            @if ($isSelectable)
                <x-table.checkbox label="Select {{ $env->key }}" data-env-select-id="{{ $env->id }}"
                    x-bind:checked="isSelected({{ $env->id }})" x-on:change="toggleSelected({{ $env->id }})" />
            @else
                <span></span>
            @endif
        @endif
        <div class="flex min-w-0 items-center gap-2">
            @if ($isLocked)
                <svg class="size-3.5 shrink-0 text-neutral-400 dark:text-fg-faint" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2">
                        <path d="M5 13a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6z" />
                        <path d="M11 16a1 1 0 1 0 2 0a1 1 0 0 0-2 0m-3-5V7a4 4 0 1 1 8 0v4" />
                    </g>
                </svg>
            @endif
            <button type="button" data-env-name-trigger
                class="env-key-label min-w-0 truncate text-left font-mono text-[13px] text-black dark:text-fg"
                title="{{ $env->key }}"
                @click="$el.closest('.data-table-row').querySelector('[data-env-settings-trigger]').click()">
                {{ $env->key }}
            </button>
            @if (! $isSharedVariable && filled($comment))
                <x-helper :helper="e($comment)" />
            @endif
            @if ($is_really_required)
                <span class="table-badge table-badge-danger shrink-0">{{ __('project.required') }}</span>
            @endif
            @if ($configValueMissing)
                <span class="table-badge table-badge-danger shrink-0" title="{{ __('project.coolify_json_requires_this_value_set') }}">{{ __('project.needs_a_value') }}</span>
            @elseif ($configForm)
                <span class="table-badge shrink-0" title="{{ __('project.set_by_coolify_json') }}">coolify.json</span>
            @endif
            @if ($sameAsProduction)
                <span class="table-badge shrink-0"
                    title="{{ __('project.this_preview_variable_has_the_production') }}">{{ __('project.production_value') }}</span>
            @endif
            @if ($composeInfo)
                <span class="table-badge shrink-0"
                    title="{{ __('project.used_by_compose_services_services', ['services' => implode(', ', $composeInfo['services'])]) }}">{{ __('project.used_by_compose') }}</span>
            @endif
            @if ($staleContainersWarning)
                <span class="table-badge table-badge-warning shrink-0" title="{{ $staleContainersWarning }}">{{ __('project.missing_container') }}</span>
            @elseif ($savedContainers !== [])
                <span class="table-badge min-w-0 truncate" title="Only these containers get this variable: {{ implode(', ', $savedContainers) }}">{{ implode(', ', $savedContainers) }}</span>
            @endif
        </div>
        @if (! $isSharedVariable)
            @if ($isMagicVariable)
                <span class="env-managed-desktop data-table-cell-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
            @else
                <span class="env-managed-desktop data-table-cell-dash">-</span>
            @endif
        @endif
        @if ($showEnvironmentType)
            <div class="env-type-desktop text-[13px] text-neutral-500 dark:text-fg-dim">{{ $rowScopeLabel }}</div>
        @endif
        @if ($isSharedVariable)
            <div class="min-w-0 truncate text-[13px] text-neutral-500 dark:text-fg-dim"
                @if ($comment) title="{{ $comment }}" @endif>
                {{ $comment ?: '-' }}
            </div>
        @endif
        @if ($isSharedVariable)
            @if ($is_multiline)
                <span class="data-table-cell-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
            @else
                <span class="data-table-cell-dash">-</span>
            @endif
        @else
            @foreach ([$is_literal, $is_multiline, $is_buildtime && !$is_redis_credential, $is_runtime && !$is_redis_credential] as $flag)
                @if ($flag)
                    <span class="data-table-cell-check">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                @else
                    <span class="data-table-cell-dash">-</span>
                @endif
            @endforeach
        @endif
        <div class="flex items-center justify-end gap-0.5 justify-self-end">
            @if ($this->connectLink)
                <a href="{{ $this->connectLink }}" class="icon-button shrink-0"
                    title="{{ __('project.connect_key_to_resources', ['key' => $key]) }}" aria-label="{{ __('project.connect_key_to_resources', ['key' => $key]) }}">
                    <x-reicon name="link" class="size-3.5" />
                </a>
            @endif
            @if (! $isLocked && ! $isValueHidden)
                <x-copy-button resolve="$wire.copyValue()" :label="__('project.copy_value')" />
            @endif
            {{-- Open modal immediately (Alpine); decrypt value in a follow-up Livewire request. --}}
            <x-modal-input :title="__('project.edit_environment_variable')" :closeOutside="false" :wireIgnore="false"
                wireOpen="editorOpen"
                @environment-variable-updated.window="if ($event.detail.envId === {{ (int) $env->id }}) modalOpen = false">
                <x-slot:content>
                    <button type="button" wire:click="loadValues" data-env-settings-trigger class="icon-button shrink-0"
                        title="{{ __('project.edit_environment_variable') }}" aria-label="{{ __('project.edit_environment_variable') }}">
                        <x-reicon name="settings" class="size-3.5" />
                    </button>
                </x-slot:content>

                <form wire:submit="submit" class="flex w-full flex-col gap-4"
                    x-data="{ isMultiline: $wire.entangle('is_multiline') }">
                    <div class="grid items-end gap-4 sm:grid-cols-2">
                        <x-forms.input id="key" :label="__('common.name')" :required="$is_redis_credential"
                            :disabled="!$canEditValue || $is_redis_credential || $composeInfo !== null" />
                        <x-forms.input id="comment" :label="__('common.comment')" :placeholder="__('project.optional_note')"
                            :helper="__('project.add_a_note_to_document_what')" maxlength="256"
                            :disabled="!$canUpdate" />
                    </div>

                    <div>
                        @if ($isValueHidden)
                            <div class="w-full">
                                <label for="{{ $this->getId() }}-hidden-value" class="mb-1 flex items-center gap-1 text-sm font-medium">{{ __('project.value') }}</label>
                                <input id="{{ $this->getId() }}-hidden-value" disabled type="text" value="Hidden (only admins can view)"
                                    class="input w-full italic !text-neutral-500 dark:!text-neutral-500" />
                            </div>
                        @elseif ($isLocked)
                            <x-forms.input id="newLockedValue" type="password" :label="__('project.value')" :copyable="false"
                                :placeholder="__('project.hidden_after_locking_enter_a_new')"
                                :helper="__('project.the_locked_value_cannot_be_shown')"
                                :disabled="!$canUpdate || $isDisabled" />
                        @else
                            {{-- Multiline: same shell while loading/loaded to avoid layout jump. --}}
                            <div x-show="isMultiline" x-cloak wire:key="env-show-value-multiline-{{ $env->id }}"
                                class="w-full">
                                <label class="mb-1 flex items-center gap-1 text-sm font-medium">
                                    {{ __('project.value') }}
                                    @if ($is_redis_credential)
                                        <x-highlighted text="*" />
                                    @endif
                                </label>
                                @if (!$valuesLoaded)
                                    <div class="input flex min-h-24 w-full items-start py-2 text-neutral-500 dark:text-fg-dim"
                                        aria-busy="true">
                                        <x-loading :text="__('project.loading_value')" />
                                    </div>
                                @else
                                    <x-forms.textarea id="value" :aria-label="__('project.value')" class="font-sans" :required="$is_redis_credential"
                                        :disabled="!$canEditValue" spellcheck />
                                @endif
                            </div>

                            {{-- Single-line: keep one label + control shell so label/input gap never changes. --}}
                            <div x-show="!isMultiline" class="w-full"
                                wire:key="env-show-value-single-{{ $env->id }}">
                                <label class="mb-1 flex items-center gap-1 text-sm font-medium">
                                    {{ __('project.value') }}
                                    @if ($is_redis_credential)
                                        <x-highlighted text="*" />
                                    @endif
                                </label>
                                <div class="relative">
                                    @if (!$valuesLoaded)
                                        <x-forms.input loading loadingText="Loading value..."
                                            defaultClass="input input-with-password-toggle" />
                                    @else
                                        <x-forms.env-var-input id="value" :aria-label="__('project.value')" type="password"
                                            canGate="manageEnvironment" :canResource="$this->resource"
                                            :required="$is_redis_credential" :disabled="!$canEditValue"
                                            :placeholder="$composeInfo['default'] ?? null"
                                            :availableVars="$isSharedVariable ? [] : $this->availableSharedVariables"
                                            :hasVaultSource="$this->hasSecretManagerSource()"
                                            :projectUuid="$this->sharedVariableScopes['project']?->uuid"
                                            :environmentUuid="$this->sharedVariableScopes['environment']?->uuid"
                                            :serverUuid="$this->sharedVariableScopes['server']?->uuid" />
                                    @endif
                                </div>
                            </div>
                        @endif
                        {{-- Keep tip mounted during value load so layout does not jump when decrypt finishes. --}}
                        @if (!$isSharedVariable && !$isValueHidden && !$isLocked)
                            <div x-cloak x-show="!isMultiline" wire:key="env-show-value-tip-{{ $env->id }}"
                                class="mt-1.5 text-xs text-neutral-500 dark:text-fg-faint">
                                {{ __('project.tip_type') }} <span
                                    class="font-mono text-coollabs dark:text-brand-light">{{ '{{' }}</span> {{ __('project.to_reference_a_shared_environment_variable') }}
                            </div>
                        @endif
                    </div>

                    @if ($legacyEscapingChangesValue)
                        <x-callout type="warning" :title="__('project.old_escaping')">
                            {{ __('project.this_variable_was_saved_before_coolify') }}
                        </x-callout>
                    @endif

                    @if ($is_shared)
                        <x-forms.input disabled type="password" id="real_value" :label="__('project.resolved_value')" />
                    @endif
                    @if ($composeInfo)
                        <x-callout type="info" :title="__('project.used_by_docker_compose')">
                            {{ __('project.used_by_services', ['services' => implode(', ', $composeInfo['services'])]) }}
                            @if ($composeInfo['default'] !== null)
                                {!! __('project.compose_default_value', ['value' => '<span class="font-mono">'.e($composeInfo['default']).'</span>']) !!}
                            @endif
                            @if ($composeInfo['default'] !== null && !$composeInfo['required'] && $canEditValue && !$isLocked)
                                <x-forms.button type="button" wire:click="useComposeDefault">
                                    {{ __('project.use_compose_default') }}
                                </x-forms.button>
                            @endif
                            @if ($composeInfo['required'])
                                {{ __('project.compose_requires_this_variable_to_have') }}
                            @endif
                        </x-callout>
                    @endif

                    @if ($showContainers)
                        <fieldset class="flex flex-col gap-2">
                            <legend class="mb-2 flex items-center gap-1.5 text-sm text-black dark:text-fg">
                                {{ __('common.containers') }}
                                <x-helper helper="The containers that get this variable, at runtime and during the build. A ${VARIABLE} reference in the Compose file works in every container." />
                            </legend>
                            <div class="rounded-lg border border-neutral-200 p-1 dark:border-white/[0.08]">
                                <x-forms.checkbox id="allContainers" :label="__('project.all_containers')" fullWidth live
                                    :disabled="! $canUpdate" />
                                @unless ($allContainers)
                                    <div class="ml-4 border-l border-neutral-200 pl-1 dark:border-white/[0.08]">
                                        @foreach ([...$this->composeServiceNames, ...$staleContainers] as $containerName)
                                            <x-forms.checkbox id="compose_services_{{ $loop->index }}" fullWidth
                                                :label="in_array($containerName, $staleContainers, true) ? e($containerName).' <span class=\'text-warning\'>(not in the Compose file)</span>' : e($containerName)"
                                                :domValue="$containerName" wire:model="compose_services"
                                                wire:key="compose-service-{{ $env->uuid }}-{{ $containerName }}"
                                                :disabled="! $canUpdate" />
                                        @endforeach
                                    </div>
                                @endunless
                            </div>
                            @error('compose_services')
                                <p class="text-xs text-error">{{ $message }}</p>
                            @enderror
                            @if ($staleContainersWarning)
                                <x-callout type="warning" :title="__('project.missing_container')">
                                    {{ $staleContainersWarning }} Remove {{ count($staleContainers) === 1 ? 'it' : 'them' }} from Containers, or add the service to the Compose file again.
                                </x-callout>
                            @endif
                        </fieldset>
                    @endif

                    @if ($showValueType || $showInterpolation || $showBuildtime || $showRuntime)
                        <div
                            class="grid gap-4 border-t border-neutral-200 pt-4 dark:border-white/[0.07] sm:grid-cols-2">
                            @if ($showValueType)
                                <x-forms.listbox id="is_multiline" htmlId="{{ $this->getId() }}-is_multiline" :label="__('project.value_type')" :live="true" :options="[
                                    ['value' => false, 'label' => __('project.single_line')],
                                    ['value' => true, 'label' => __('common.multiline')],
                                ]"
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showInterpolation)
                                <x-forms.listbox id="is_literal" htmlId="{{ $this->getId() }}-is_literal" :label="__('project.interpolation')" :options="[
                                    ['value' => false, 'label' => 'Interpolate $VARIABLES'],
                                    ['value' => true, 'label' => 'Literal (keep $ characters as-is)'],
                                ]"
                                    :helper="__('project.literal_means_variables_in_the_value')"
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showBuildtime)
                                <x-forms.listbox id="is_buildtime" htmlId="{{ $this->getId() }}-is_buildtime" :label="__('project.build_time')" :options="[
                                    ['value' => true, 'label' => 'Available during build (a change needs a rebuild)'],
                                    ['value' => false, 'label' => __('project.not_available_during_build')],
                                ]"
                                    helper="Make this variable available during the Docker build process. Useful for build secrets and dependencies.<br><br>A change to a build-time variable needs a new build, because the variable can change the image. A restart cannot apply it. Select <b>Not available during build</b> when only the running application reads the variable. Then a restart applies a change."
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showRuntime)
                                <x-forms.listbox id="is_runtime" htmlId="{{ $this->getId() }}-is_runtime" :label="__('project.runtime')" :options="[
                                    ['value' => true, 'label' => __('project.available_in_the_container')],
                                    ['value' => false, 'label' => __('project.not_available_in_the_container')],
                                ]" :helper="__('project.make_this_variable_available_in_the')"
                                    :disabled="! $canUpdate" />
                            @endif
                        </div>
                    @endif

                    @if (!$isSharedVariable)
                        <x-environment-variable-warning :problematic-variables="$problematicVariables" />
                    @endif

                    @if ($canUpdate || $canDelete)
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                            <div data-environment-variable-delete-action>
                                @if ($canDelete)
                                    @if (!$isMagicVariable)
                                        <x-modal-confirmation :title="__('project.confirm_environment_variable_deletion')" isErrorButton
                                            :buttonTitle="__('common.delete')" submitAction="delete"
                                            :actions="[__('project.the_selected_environment_variable_will_be')]"
                                            confirmationText="{{ $key }}"
                                            confirmationLabel="Please confirm the execution of the actions by entering the Environment Variable Name below"
                                            :shortConfirmationLabel="__('project.environment_variable_name')" :confirmWithPassword="false"
                                            step2ButtonText="Permanently Delete" />
                                    @endif
                                @endif
                            </div>
                            <div class="ml-auto flex flex-wrap gap-2" data-environment-variable-update-actions>
                                @if ($this->connectLink)
                                    <a href="{{ $this->connectLink }}" class="button" title="{{ __('project.add_this_variable_to_resources_and') }}">
                                        <x-reicon name="link" class="size-3.5" />
                                        {{ __('common.connect_to_resources') }}
                                    </a>
                                @endif
                                @if ($canUpdate && !$isLocked && !$isMagicVariable)
                                    <div wire:key="env-lock-action-{{ $env->id }}">
                                        <x-modal-confirmation :title="__('project.lock_environment_variable')" :buttonTitle="__('project.lock')"
                                            submitAction="lock"
                                            :actions="['The value will be hidden. You cannot see or copy it again.', 'You can still replace the value with a new one, but you cannot unlock the variable.']"
                                            :confirmWithText="false" :confirmWithPassword="false" step2ButtonText="Lock" />
                                    </div>
                                @endif
                                @if ($canUpdate && !$isDisabled)
                                    <fieldset disabled wire:dirty.attr.remove="disabled">
                                        <x-forms.button type="submit" isHighlighted wire:target="submit">
                                            {{ __('project.update_variable') }}
                                        </x-forms.button>
                                    </fieldset>
                                @endif
                            </div>
                        </div>
                    @endif
                </form>
            </x-modal-input>
        </div>
    </div>
</div>
