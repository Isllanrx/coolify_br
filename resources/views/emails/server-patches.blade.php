<x-emails.layout>
{{ __('emails.count_package_updates_are_available_for', ['count' => $total_updates, 'name' => $name]) }}

## {{ __('emails.summary') }}

- {{ __('emails.operating_system_value', ['value' => ucfirst($osId)]) }}
- {{ __('emails.package_manager_value', ['value' => $package_manager]) }}
- {{ __('emails.total_updates_value', ['value' => $total_updates]) }}
@if (isset($security_updates))
{{ __('emails.security_updates_security_updates_other_updates', ['security_updates' => $security_updates, 'security_updates_2' => max(0, $total_updates - $security_updates)]) }}
@endif
@if (isset($security_updates, $automatic_security_updates_time))
{{ __('emails.automatic_security_updates_are_configured_to', ['automatic_security_updates_time' => $automatic_security_updates_time]) }}
@endif
@if ($reboot_required ?? false)
- {{ __('emails.a_reboot_is_required_to_apply_installed') }}
@endif

## {{ __('emails.available_updates') }}

@if ($total_updates > 0)
@foreach ($updates as $update)

{{ __('emails.package_package_architecture_from_version_current', ['package' => $update['package'].(($update['security'] ?? false) ? ' [security]' : ''), 'architecture' => $update['architecture'] ?? 'unknown', 'current' => $update['current_version'], 'new' => $update['new_version'], 'repository' => $update['repository'] ?? 'Unknown']) }}
@endforeach

## {{ __('emails.security_considerations') }}

{{ __('emails.some_of_these_updates_may_include') }}

### {{ __('emails.critical_packages_that_may_require_container') }}
@php
$criticalPackages = collect($updates)->filter(fn ($update) => filled($update['risk'] ?? null));
@endphp

@if ($criticalPackages->count() > 0)
@foreach ($criticalPackages as $package)
- {{ __('emails.package_current_new', ['package' => $package['package'], 'current' => $package['current_version'], 'new' => $package['new_version']]) }}
@endforeach
@else
{{ __('emails.no_critical_packages_requiring_container_restarts') }}
@endif

## {{ __('emails.next_steps') }}

1. {{ __('emails.review_the_available_updates') }}
2. {{ __('emails.plan_maintenance_window_if_critical_packages') }}
3. {{ __('emails.apply_updates_through_the_coolify_dashboard') }}
4. {{ __('emails.monitor_services_after_updates_are_applied') }}
@else
{{ __('emails.your_server_is_up_to_date') }}
@endif

---

{{ __('emails.you_can_manage_server_patches_in', ['url' => $server_url]) }}
</x-emails.layout>
