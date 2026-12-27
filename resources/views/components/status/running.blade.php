@props([
    'status' => 'Running',
    'title' => null,
    'lastDeploymentLink' => null,
    'noLoading' => false,
])
@php
    if (str($status)->contains('(')) {
        $displayStatus = $status;
        $healthStatus = null;
    } elseif (str($status)->contains(':') && ! str($status)->startsWith('Proxy')) {
        $parts = explode(':', $status);
        $displayStatus = str($parts[0])->headline()->value();
        $healthStatus = $parts[1] ?? null;
    } else {
        $displayStatus = str($status)->headline()->value();
        $healthStatus = null;
    }

    $badgeStatus = $healthStatus ? "{$displayStatus} ({$healthStatus})" : $displayStatus;
    $showUnknownHelper = ! str($status)->startsWith('Proxy') && (str($status)->contains('unknown') || str($healthStatus)->contains('unknown'));
    $showUnhealthyHelper = ! str($status)->startsWith('Proxy') && (str($status)->contains('unhealthy') || str($healthStatus)->contains('unhealthy'));
    $unknownHelper = __('common.no_health_check_configured_the_resource');
    $unhealthyHelper = __('common.unhealthy_state_the_health_check_is');
@endphp
<div class="flex items-center gap-1 leading-none">
    @if ($lastDeploymentLink)
        <x-status-badge as="a" href="{{ $lastDeploymentLink }}" target="_blank" status="{{ $badgeStatus }}" type="success"
            title="{{ $title }}" class="cursor-pointer underline" />
    @else
        <x-status-badge status="{{ $badgeStatus }}" type="success" title="{{ $title }}" />
    @endif
    @if ($showUnknownHelper)
        <div>
            <x-helper
                :helper="$unknownHelper">
                <x-slot:icon>
                    <x-status-badge :status="__('common.no_healthcheck')" type="warning" class="cursor-help" />
                </x-slot:icon>
            </x-helper>
        </div>
    @endif
    @if ($showUnhealthyHelper)
        <div>
            <x-helper
                :helper="$unhealthyHelper">
                <x-slot:icon>
                    <x-status-badge :status="__('common.unhealthy')" type="warning" class="cursor-help" />
                </x-slot:icon>
            </x-helper>
        </div>
    @endif
</div>
