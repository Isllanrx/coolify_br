<x-emails.layout>
@if ($pull_request_id === 0)
{{ __('emails.a_new_version_of_name_is', ['name' => $name, 'fqdn' => $fqdn]) }}
@else
{{ __('emails.pull_request_id_of_name_deployed', ['id' => $pull_request_id, 'name' => $name, 'fqdn' => $fqdn]) }}
@endif

<x-emails.deployment-commit :commit="$commit ?? null" />
[{{ __('emails.view_deployment_logs') }}]({{ $deployment_url }})

</x-emails.layout>
