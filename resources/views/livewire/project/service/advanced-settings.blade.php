<div class="grid gap-4 sm:grid-cols-2">
    @if ($resourceType === 'application')
        @if (str($serviceApplication->image)->contains('pocketbase'))
            <x-forms.listbox id="isGzipEnabled" :label="__('common.gzip_compression')"
                :helper="__('service.pocketbase_keeps_compression_disabled_so_server')"
                :disabled="true" :options="[
                    ['value' => true, 'label' => __('common.enabled')],
                    ['value' => false, 'label' => __('common.disabled')],
                ]" />
        @else
            <x-forms.listbox id="isGzipEnabled" :label="__('common.gzip_compression')"
                :options="[
                    ['value' => true, 'label' => __('common.enabled')],
                    ['value' => false, 'label' => __('common.disabled')],
                ]" />
        @endif
        <x-forms.listbox id="isStripprefixEnabled" :label="__('common.path_prefixes')"
            :options="[
                ['value' => true, 'label' => __('common.strip_prefixes')],
                ['value' => false, 'label' => __('service.keep_prefixes')],
            ]" />
        <x-forms.listbox id="excludeFromStatus" :label="__('service.service_status')"
            :options="[
                ['value' => false, 'label' => __('service.include_in_status')],
                ['value' => true, 'label' => __('service.exclude_from_status')],
            ]" />
        <x-forms.listbox id="isLogDrainEnabled" :label="__('common.log_drain')"
            :options="[
                ['value' => true, 'label' => __('service.send_logs_to_drain')],
                ['value' => false, 'label' => __('service.do_not_drain_logs')],
            ]" />
        <x-forms.input type="number" min="0" id="maxRestartCount" :label="__('common.max_restart_count')"
            :helper="__('service.maximum_number_of_docker_restarts_before')"
            canGate="update" :canResource="$serviceApplication" />
        @if ($showCertificateResolver)
            <x-forms.listbox id="certificateResolverMode" :label="__('common.certificate_resolver')" live
                :helper="__('service.sets_the_traefik_certificate_resolver_for')"
                canGate="update" :canResource="$serviceApplication" :options="[
                    ['value' => 'server', 'label' => __('common.server_setting_resolver', ['resolver' => $serverCertificateResolver])],
                    ['value' => 'none', 'label' => __('common.none_use_your_own_certificates')],
                    ['value' => 'custom', 'label' => __('common.custom_resolver')],
                ]" />
            @if ($certificateResolverMode === 'custom')
                <x-forms.input id="certificateResolverName" :label="__('service.certificate_resolver_name')" placeholder="cloudflare"
                    required :helper="__('service.name_of_a_certificate_resolver_defined')"
                    canGate="update" :canResource="$serviceApplication" />
            @endif
        @endif
    @else
        <x-forms.listbox id="excludeFromStatus" :label="__('service.service_status')"
            :options="[
                ['value' => false, 'label' => __('service.include_in_status')],
                ['value' => true, 'label' => __('service.exclude_from_status')],
            ]" />
        <x-forms.listbox id="isLogDrainEnabled" :label="__('common.log_drain')"
            :options="[
                ['value' => true, 'label' => __('service.send_logs_to_drain')],
                ['value' => false, 'label' => __('service.do_not_drain_logs')],
            ]" />
    @endif
</div>
