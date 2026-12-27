<form class="flex w-full flex-col gap-4" wire:submit='submit'
    x-data="{ isMultiline: $wire.entangle('is_multiline') }">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-forms.input :placeholder="__('project.node_env')" id="key" :label="__('common.name')" required />
        <x-forms.input id="comment" :label="__('common.comment')" :placeholder="__('project.optional_note')"
            :helper="__('project.add_a_note_to_document_what')" maxlength="256" />
    </div>
    <div>
        <template x-if="isMultiline">
            <div wire:key="env-value-textarea">
                <x-forms.textarea id="value" :label="__('project.value')" required class="font-sans" spellcheck />
            </div>
        </template>
        <template x-if="!isMultiline">
            <div wire:key="env-value-input">
                <x-forms.env-var-input placeholder="production" id="value" :label="__('project.value')" required
                    canGate="manageEnvironment" :canResource="$resource"
                    :availableVars="$shared ? [] : $this->availableSharedVariables"
                    :hasVaultSource="$this->hasSecretManagerSource()"
                    :projectUuid="$this->sharedVariableScopes['project']?->uuid"
                    :environmentUuid="$this->sharedVariableScopes['environment']?->uuid"
                    :serverUuid="$this->sharedVariableScopes['server']?->uuid" />
            </div>
        </template>
        @if (!$shared)
            <div x-cloak x-show="!isMultiline" wire:key="env-value-tip"
                class="mt-1.5 text-xs text-neutral-500 dark:text-fg-faint">
                {{ __('project.tip_type') }} <span class="font-mono text-coollabs dark:text-brand-light">{{ '{{' }}</span> {{ __('project.to_reference_a_shared_environment_variable') }}
            </div>
        @endif
    </div>

    <div class="grid gap-4 border-t border-neutral-200 pt-4 dark:border-white/[0.07] sm:grid-cols-2">
        <x-forms.listbox id="is_multiline" :label="__('project.value_type')" :live="true" :options="[
            ['value' => false, 'label' => __('project.single_line')],
            ['value' => true, 'label' => __('common.multiline')],
        ]" />
        @if (!$shared)
            <x-forms.listbox id="is_literal" :label="__('project.interpolation')" :options="[
                ['value' => false, 'label' => 'Interpolate $VARIABLES'],
                ['value' => true, 'label' => 'Literal (keep $ characters as-is)'],
            ]"
                :helper="__('project.literal_means_variables_in_the_value')" />
            <x-forms.listbox id="is_buildtime" :label="__('project.build_time')" :options="[
                ['value' => true, 'label' => 'Available during build (a change needs a rebuild)'],
                ['value' => false, 'label' => __('project.not_available_during_build')],
            ]"
                helper="Make this variable available during the Docker build process. Useful for build secrets and dependencies.<br><br>A change to a build-time variable needs a new build, because the variable can change the image. A restart cannot apply it. Select <b>Not available during build</b> when only the running application reads the variable. Then a restart applies a change." />
            <x-forms.listbox id="is_runtime" :label="__('project.runtime')" :options="[
                ['value' => true, 'label' => __('project.available_in_the_container')],
                ['value' => false, 'label' => __('project.not_available_in_the_container')],
            ]" :helper="__('project.make_this_variable_available_in_the')" />
            @if ($canLeavePreviewValueEmpty)
                <x-forms.listbox id="copy_value_to_preview" :label="__('project.preview_value')" :options="[
                    ['value' => true, 'label' => 'Copy production value'],
                    ['value' => false, 'label' => 'Leave empty'],
                ]"
                    :helper="__('project.coolify_also_adds_this_variable_to')" />
            @endif
        @endif
    </div>

    @if (!$shared)
        <x-environment-variable-warning :problematic-variables="$problematicVariables" />
    @endif

    <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
        <x-forms.button type="submit" @click="modalOpen = false">
            {{ __('common.add_variable') }}
        </x-forms.button>
    </div>
</form>
