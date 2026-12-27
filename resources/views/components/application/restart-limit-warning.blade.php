@props(['application'])

@if (method_exists($application, 'stoppedAfterRestartLimit') && $application->stoppedAfterRestartLimit())
    @php($restartLimit = method_exists($application, 'restartLimitMaximum') ? $application->restartLimitMaximum() : ($application->max_restart_count ?? 0))
    @php($displayRestartCount = max($application->restart_count ?? 0, $restartLimit))
    <x-status-badge
        :status="__('common.restart_limit_reached')"
        type="warning"
        :title="__('common.container_has_crashed_and_coolify_stopped', ['count' => $displayRestartCount])" />
@endif
