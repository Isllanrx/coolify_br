<div class="flex flex-col gap-4">
    @if ($isApplication || $scopeType === 'team')
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @if ($isApplication)
                <x-forms.listbox id="appScanEnabled" :label="__('image_scan.scan_this_app')" onChange="$commit"
                    :disabled="! $canEdit" :helper="__('image_scan.off_stops_the_scans_of_this')"
                    :options="[['value' => '1', 'label' => 'On'], ['value' => '0', 'label' => 'Off']]" />
                @if ($isDockerImage)
                    <x-forms.listbox id="buildsByTeam" :label="__('image_scan.who_builds_this_image')" onChange="$commit"
                        :disabled="! $canEdit"
                        :helper="__('image_scan.coolify_detects_whether_your_team_builds')"
                        :options="[
                            ['value' => '', 'label' => 'Detect automatically'],
                            ['value' => '1', 'label' => 'My team'],
                            ['value' => '0', 'label' => 'Someone else'],
                        ]" />
                @endif
            @else
                <x-forms.listbox id="scanNewServers" :label="__('image_scan.scan_images_on_new_servers')" onChange="$commit"
                    :disabled="! $canEdit"
                    :helper="__('image_scan.pre_selects_image_scanning_when_someone')"
                    :options="$onOff" />
            @endif
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        <div class="min-w-0">
            <x-forms.inherited-listbox id="gateMode" :label="__('image_scan.block_deploys')"
                :disabled="! $canEdit || ! $appScanOn" :inheritLabel="$inheritLabels['gate_mode'] ?? null"
                :options="$gateModeOptions" :helper="$gateHelper" />
            @if (! $appScanOn)
                <p class="mt-1.5 text-[12px] text-neutral-500 dark:text-fg-faint">{{ __('image_scan.turn_on_the_scan_for_this') }}</p>
            @endif
        </div>
        <x-forms.inherited-listbox id="onScanError" :label="__('image_scan.if_the_scan_cannot_run')" :disabled="! $canEdit"
            :inheritLabel="$inheritLabels['on_scan_error'] ?? null" :options="$onScanErrorOptions"
            :helper="__('image_scan.applies_when_block_deploys_is_on')" />
        <x-forms.inherited-listbox id="countMedium" :label="__('image_scan.count_medium_problems')" :disabled="! $canEdit"
            :inheritLabel="$inheritLabels['count_medium'] ?? null" :options="$countMediumOptions"
            :helper="__('image_scan.medium_problems_that_an_update_fixes')" />
    </div>

    @if (in_array($scopeType, ['instance', 'team', 'server'], true))
        <p class="text-[12px] text-neutral-500 dark:text-fg-faint">{{ __('image_scan.block_deploys_applies_only_to_apps') }}</p>
    @endif
</div>
