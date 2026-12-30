<x-emails.layout>
{{ __('emails.failed_to_check_for_package_updates', ['name' => $name]) }}

## {{ __('emails.error_details') }}

- {{ __('emails.operating_system_value', ['value' => ucfirst($osId)]) }}
- {{ __('emails.package_manager_value', ['value' => $package_manager]) }}
- {{ __('emails.error_value', ['value' => $error]) }}

---

{{ __('emails.you_can_manage_your_server_and', ['url' => $server_url]) }}
</x-emails.layout>
