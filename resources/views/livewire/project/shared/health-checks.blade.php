@php
    $canUpdate = auth()->user()->can('update', $resource);
@endphp

<form wire:submit="submit" class="application-settings-form flex flex-col gap-6">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section id="healthcheck-configuration-section" :title="__('common.healthcheck')"
        :helper="__('project.define_how_coolify_determines_whether_this')">
        <x-slot:actions>
            @if (!$healthCheckEnabled)
                <x-modal-confirmation :disabled="!auth()->user()->can('update', $resource)"
                    :authDisabled="!auth()->user()->can('update', $resource)"
                    :title="__('common.enable_healthcheck')" :buttonTitle="__('common.enable')"
                    submitAction="toggleHealthcheck" :actions="[__('project.enable_healthcheck_for_this_resource')]"
                    warningMessage="If the healthcheck fails, your application will become inaccessible. Review the <a href='https://coolify.io/docs/knowledge-base/health-checks' target='_blank' class='underline text-white'>Healthchecks guide</a> before continuing."
                    step2ButtonText="Enable healthcheck" :confirmWithText="false"
                    :confirmWithPassword="false" isHighlightedButton />
            @else
                <x-forms.button canGate="update" :canResource="$resource" type="button"
                    wire:click="toggleHealthcheck">
                    {{ __('common.disable') }}
                </x-forms.button>
            @endif
        </x-slot:actions>

        @if ($customHealthcheckFound)
            @php
                $healthcheckSource = data_get($resource, 'build_pack') === 'dockerimage' ? 'image' : 'Dockerfile';
            @endphp
            <div class="mb-4">
                @if ($healthCheckEnabled)
                    <x-callout type="warning" title="{{ ucfirst($healthcheckSource) }} HEALTHCHECK replaced">
                        {{ __('project.this_healthcheck_replaces_the_healthcheck_from', ['healthcheck_source' => $healthcheckSource, 'healthcheck_source_2' => $healthcheckSource]) }}
                    </x-callout>
                @else
                    <x-callout type="info" title="{{ ucfirst($healthcheckSource) }} HEALTHCHECK in use">
                        {{ __('project.the_application_uses_the_healthcheck_from', ['healthcheck_source' => $healthcheckSource]) }}
                    </x-callout>
                @endif
            </div>
        @endif

        <div class="max-w-xs">
            <x-forms.listbox id="healthCheckType" :label="__('project.check_type')" required :options="[
                ['value' => 'http', 'label' => __('project.http_request')],
                ['value' => 'cmd', 'label' => __('project.container_command')],
            ]" :disabled="! $canUpdate" />
        </div>
        <div x-show="$wire.healthCheckType === 'http'" @if ($healthCheckType !== 'http') x-cloak @endif>
            <x-application.settings-subsection id="healthcheck-request-section" :title="__('project.http_request')"
                :helper="__('project.coolify_sends_this_request_from_inside')">
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <x-forms.listbox id="healthCheckMethod" :label="__('common.method')" required :options="[
                        ['value' => 'GET', 'label' => 'GET'],
                        ['value' => 'HEAD', 'label' => 'HEAD'],
                        ['value' => 'POST', 'label' => 'POST'],
                        ['value' => 'OPTIONS', 'label' => 'OPTIONS'],
                    ]" :disabled="! $canUpdate" />
                    <x-forms.listbox id="healthCheckScheme" :label="__('project.scheme')" required :options="[
                        ['value' => 'http', 'label' => 'HTTP'],
                        ['value' => 'https', 'label' => 'HTTPS'],
                    ]" :disabled="! $canUpdate" />
                    <x-forms.input canGate="update" :canResource="$resource" id="healthCheckHost"
                        placeholder="localhost" :label="__('common.host')" required />
                    <x-forms.input canGate="update" :canResource="$resource" type="number"
                        id="healthCheckPort" :helper="__('project.uses_the_first_exposed_port_when')" placeholder="80"
                        :label="__('common.port')" />
                </div>
                <div class="mt-4 grid gap-4 md:grid-cols-[minmax(0,1fr)_10rem]">
                    <x-forms.input canGate="update" :canResource="$resource" id="healthCheckPath"
                        placeholder="/health" :label="__('common.path')" required />
                    <x-forms.input canGate="update" :canResource="$resource" type="number"
                        id="healthCheckReturnCode" placeholder="200"
                        :helper="__('project.any_2xx_or_3xx_response_always')" :label="__('project.expected_code')" required />
                </div>
                <div class="mt-4">
                    <x-forms.input canGate="update" :canResource="$resource" id="healthCheckResponseText"
                        placeholder="OK" :label="__('project.expected_response_text')"
                        :helper="__('project.the_response_body_must_contain_this')" />
                </div>
            </x-application.settings-subsection>
        </div>
        <div x-show="$wire.healthCheckType !== 'http'" @if ($healthCheckType === 'http') x-cloak @endif>
            <x-application.settings-subsection id="healthcheck-command-section" :title="__('project.container_command')"
                :helper="__('project.the_command_must_exit_with_code')">
                <x-callout type="warning" :title="__('project.shell_operators_are_not_supported')">
                    {{ __('project.the_command_runs_directly_inside_the') }}
                    are blocked.
                </x-callout>
                <div class="mt-4">
                    <x-forms.input canGate="update" :canResource="$resource" id="healthCheckCommand"
                        :label="__('project.command')" :placeholder="__('project.pg_isready_u_postgres')"
                        :helper="__('project.use_a_single_executable_command_without')"
                        required x-bind:required="$wire.healthCheckType === 'cmd'" />
                </div>
            </x-application.settings-subsection>
        </div>

        <x-application.settings-subsection id="healthcheck-timing-section" :title="__('project.timing_and_retries')"
            :helper="__('project.control_how_quickly_healthchecks_start_repeat')">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-forms.input canGate="update" :canResource="$resource" min="1" type="number"
                    id="healthCheckInterval" placeholder="30" :label="__('common.interval_seconds')" required />
                <x-forms.input canGate="update" :canResource="$resource" min="1" type="number"
                    id="healthCheckTimeout" placeholder="30" :label="__('common.timeout_seconds')" required />
                <x-forms.input canGate="update" :canResource="$resource" min="1" type="number"
                    id="healthCheckRetries" placeholder="3" :label="__('common.retries')" required />
                <x-forms.input canGate="update" :canResource="$resource" min="1" type="number"
                    id="healthCheckStartPeriod" placeholder="30" :label="__('common.start_period_seconds')" required />
            </div>
        </x-application.settings-subsection>
    </x-application.settings-section>
</form>
