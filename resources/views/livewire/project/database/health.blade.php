<form wire:submit="submit" class="application-settings-form flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section :title="__('common.healthcheck')"
        :description="__('database.define_how_docker_checks_this_database')">
        <x-slot:actions>
            @if (!$healthCheckEnabled)
                <x-modal-confirmation :title="__('common.enable_healthcheck')" :buttonTitle="__('database.enable_healthcheck')"
                    submitAction="toggleHealthcheck" :actions="[__('database.enable_healthcheck_for_this_database')]"
                    warningMessage="A failing probe marks the database unhealthy. Review the healthcheck guide before enabling it."
                    step2ButtonText="Enable healthcheck" :confirmWithText="false" :confirmWithPassword="false"
                    isHighlightedButton />
            @else
                <x-forms.button canGate="update" :canResource="$database"
                    wire:click="toggleHealthcheck" type="button">{{ __('database.disable_healthcheck') }}</x-forms.button>
            @endif
        </x-slot:actions>

        @if (!$healthCheckEnabled)
            <x-callout type="warning" :title="__('database.healthcheck_disabled')">
                {{ __('database.docker_is_not_running_a_healthcheck') }}
            </x-callout>
        @endif

        <div class="{{ !$healthCheckEnabled ? 'mt-4 ' : '' }}grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-forms.input canGate="update" :canResource="$database" min="1" type="number"
                id="healthCheckInterval" placeholder="15" :label="__('common.interval_seconds')" required />
            <x-forms.input canGate="update" :canResource="$database" min="1" type="number"
                id="healthCheckTimeout" placeholder="5" :label="__('common.timeout_seconds')" required />
            <x-forms.input canGate="update" :canResource="$database" min="1" type="number"
                id="healthCheckRetries" placeholder="5" :label="__('common.retries')" required />
            <x-forms.input canGate="update" :canResource="$database" min="0" type="number"
                id="healthCheckStartPeriod" placeholder="5" :label="__('common.start_period_seconds')" required />
        </div>
    </x-application.settings-section>
</form>
