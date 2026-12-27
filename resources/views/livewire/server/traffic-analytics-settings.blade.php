<div class="application-settings-form flex w-full flex-col gap-6">
    <form wire:submit.prevent="saveTrafficAnalyticsSettings" class="contents">
        @if ($isTrafficAnalyticsEnabled)
            <x-unsaved-bar action="saveTrafficAnalyticsSettings"
                targets="trafficTopn,trafficSampleThreshold,trafficRetention1hDays,trafficRetention1dDays,isGeoipEnabled,geoipRefreshDays,geoipMaxmindLicenseKey,trafficIpMode" />
        @endif

        <x-application.settings-section id="server-traffic-analytics-settings-section" :title="__('common.traffic_analytics')"
            :helper="__('server.control_proxy_traffic_collection_retention_and')">
            <x-slot:actions>
                @if ($isTrafficAnalyticsEnabled)
                    <div class="flex items-center gap-3">
                        <x-modal-confirmation :title="__('server.disable_traffic_analytics_2')"
                            :buttonTitle="__('server.disable_traffic_analytics')" submitAction="toggleTrafficAnalytics"
                            :actions="[
                                __('server.disabling_traffic_analytics_will_restart_sentinel'),
                            ]"
                            :warningMessage="__('server.application_traffic_may_be_interrupted_while')"
                            :confirmWithText="false" :confirmWithPassword="false" :ignoreWire="false"
                            :step2ButtonText="__('server.disable_traffic_analytics')"
                            :disabled="! auth()->user()->can('update', $server)"
                            :authDisabled="! auth()->user()->can('update', $server)" />
                    </div>
                @endif
            </x-slot:actions>

            @if ($outdatedCaddyImage)
                <x-server.caddy-image-outdated-callout :image="$outdatedCaddyImage" />
            @endif

            @if ($isTrafficAnalyticsEnabled)
                @if ($caddyRedeployNote)
                    <x-callout type="info" :title="__('server.redeploy_to_start_logging')">{{ $caddyRedeployNote }}</x-callout>
                @endif
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                        id="trafficTopn" :label="__('server.top_n_cap')" required
                        :helper="__('server.maximum_distinct_values_kept_per_dimension')" />
                    <x-forms.input canGate="update" :canResource="$server" type="number" min="0"
                        id="trafficSampleThreshold" :label="__('server.sample_threshold')" required
                        :helper="__('server.events_per_second_above_which_sentinel')" />
                    <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                        id="trafficRetention1hDays" :label="__('server.hourly_retention')" required
                        :helper="__('server.days_of_hourly_rollups_to_keep')" />
                    <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                        id="trafficRetention1dDays" :label="__('server.daily_retention')" required
                        :helper="__('server.days_of_daily_rollups_to_keep')" />
                    <x-forms.listbox canGate="update" :canResource="$server"
                        id="isGeoipEnabled" :label="__('server.geolocation')"
                        :options="[
                            ['value' => true, 'label' => __('common.enabled')],
                            ['value' => false, 'label' => __('common.disabled')],
                        ]"
                        :helper="__('server.country_enrichment_from_visitor_ips_disable')" />
                    <x-forms.listbox canGate="update" :canResource="$server"
                        id="trafficIpMode" :label="__('server.client_ip_addresses')"
                        :options="[
                            ['value' => 'full', 'label' => __('server.full')],
                            ['value' => 'anonymized', 'label' => __('server.anonymized_24_ipv4_48_ipv6')],
                            ['value' => 'off', 'label' => __('common.disabled')],
                        ]"
                        :helper="__('server.how_sentinel_stores_visitor_ips_for')" />
                    <x-forms.input canGate="update" :canResource="$server" type="number" min="1"
                        id="geoipRefreshDays" :label="__('server.geoip_refresh_interval')" required
                        :helper="__('server.days_between_geoip_database_update_checks')" />
                    <x-forms.input canGate="update" :canResource="$server" type="password"
                        id="geoipMaxmindLicenseKey" :label="__('server.maxmind_geoip_license_key')" :placeholder="__('common.optional')"
                        :helper="__('server.used_to_download_the_geolite2_database')" />
                </div>
            @else
                <x-empty size="sm" :title="__('server.traffic_analytics_is_disabled')"
                    :description="$unsupportedReason ?? __('server.enable_traffic_analytics_to_collect_proxy')"
                    icon-name="dashboard">
                    <x-slot:contents>
                        <div class="flex items-center gap-3">
                            @if ($unsupportedReason)
                                <x-forms.button disabled :tooltip="$unsupportedReason">
                                    {{ __('server.enable_traffic_analytics') }}
                                </x-forms.button>
                            @else
                            <x-modal-confirmation :title="__('server.enable_traffic_analytics_2')"
                                :buttonTitle="__('server.enable_traffic_analytics')" submitAction="toggleTrafficAnalytics"
                                :actions="[
                                    __('server.enabling_traffic_analytics_will_restart_sentinel'),
                                ]"
                                :warningMessage="__('server.application_traffic_may_be_interrupted_while')"
                                :confirmWithText="false" :confirmWithPassword="false" :ignoreWire="false"
                                :step2ButtonText="__('server.enable_traffic_analytics')" isHighlightedButton
                                :disabled="! auth()->user()->can('update', $server)"
                                :authDisabled="! auth()->user()->can('update', $server)" />
                            @endif
                        </div>
                    </x-slot:contents>
                </x-empty>
            @endif
        </x-application.settings-section>
    </form>
</div>
