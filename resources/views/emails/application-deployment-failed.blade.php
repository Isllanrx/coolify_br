<x-emails.layout>
@if (! empty($blocked))
{{ $blocked }}.

The image scan blocked the deployment of {{ $name }}. See the Vulnerabilities page of the application for the results.
@elseif ($pull_request_id === 0)
{{ __('emails.failed_to_deploy_a_new_version', ['name' => $name, 'fqdn' => $fqdn, 'fqdn_2' => $fqdn]) }}
@else
{{ __('emails.failed_to_deploy_a_pull_request', ['id' => $pull_request_id, 'name' => $name, 'fqdn' => $fqdn]) }}
@endif

<x-emails.deployment-commit :commit="$commit ?? null" />
[{{ __('emails.view_deployment_logs') }}]({{ $deployment_url }})
</x-emails.layout>
