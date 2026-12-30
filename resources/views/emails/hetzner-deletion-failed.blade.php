<x-emails.layout>
{{ __('common.failed_to_delete_hetzner_server_id', ['id' => $hetznerServerId]) }}

{{ __('common.error_2') }}
<pre>
{{ $errorMessage }}
</pre>

{{ __('emails.the_server_has_been_removed_from') }}

{{ __('emails.please_check_your_hetzner_cloud_console') }}

</x-emails.layout>
