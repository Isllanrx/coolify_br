<x-emails.layout>
{{ __('emails.count_server_s_are_running_outdated', ['count' => $count]) }}

## {{ __('emails.affected_servers') }}

@foreach ($servers as $server)
@php
    $serverName = data_get($server, 'name', 'Unknown Server');
    $serverUrl = data_get($server, 'url', '#');
    $info = data_get($server, 'outdatedInfo', []);
    $current = data_get($info, 'current', 'unknown');
    $latest = data_get($info, 'latest', 'unknown');
    $isPatch = (data_get($info, 'type', 'patch_update') === 'patch_update');
    $hasNewerBranch = isset($info['newer_branch_target']);
    $hasUpgrades = $hasUpgrades ?? false;
    if (!$isPatch || $hasNewerBranch) {
        $hasUpgrades = true;
    }
    // Add 'v' prefix for display
    $current = str_starts_with($current, 'v') ? $current : "v{$current}";
    $latest = str_starts_with($latest, 'v') ? $latest : "v{$latest}";

    // For minor upgrades, use the upgrade_target (e.g., "v3.6")
    if (!$isPatch && data_get($info, 'upgrade_target')) {
        $upgradeTarget = data_get($info, 'upgrade_target');
        $upgradeTarget = str_starts_with($upgradeTarget, 'v') ? $upgradeTarget : "v{$upgradeTarget}";
    } else {
        // For patch updates, show the full version
        $upgradeTarget = $latest;
    }

    // Get newer branch info if available
    if ($hasNewerBranch) {
        $newerBranchTarget = data_get($info, 'newer_branch_target', 'unknown');
        $newerBranchLatest = data_get($info, 'newer_branch_latest', 'unknown');
        $newerBranchLatest = str_starts_with($newerBranchLatest, 'v') ? $newerBranchLatest : "v{$newerBranchLatest}";
    }
@endphp
@if ($isPatch && $hasNewerBranch)
- {{ __('emails.also_available_branch_latest_patch_branchlatest', ['name' => $serverName, 'url' => $serverUrl, 'current' => $current, 'target' => $upgradeTarget, 'branch' => $newerBranchTarget, 'branchLatest' => $newerBranchLatest]) }}
@elseif ($isPatch)
- {{ __('emails.url_current_target_patch_update_available', ['name' => $serverName, 'url' => $serverUrl, 'current' => $current, 'target' => $upgradeTarget]) }}
@else
- {{ __('emails.url_current_latest_patch_latest_target', ['name' => $serverName, 'url' => $serverUrl, 'current' => $current, 'latest' => $latest, 'target' => $upgradeTarget]) }}
@endif
@endforeach

## {{ __('emails.recommendation') }}

{{ __('emails.it_is_recommended_to_test_the') }}

@if ($hasUpgrades ?? false)
{{ __('emails.important_for_minor_version_upgrades_before') }}
@endif

## {{ __('emails.next_steps') }}

1. {{ __('emails.review_the_traefik_release_notes_https') }}
2. {{ __('emails.test_the_new_version_in_a') }}
3. {{ __('emails.update_your_proxy_configuration_when_ready') }}
4. {{ __('emails.monitor_services_after_the_update') }}

---

{{ __('emails.click_on_any_server_name_above') }}
</x-emails.layout>
