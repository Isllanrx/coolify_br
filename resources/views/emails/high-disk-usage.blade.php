<x-emails.layout>
{{ __('emails.your_server_name_has_high_disk', ['name' => $name, 'usage' => $disk_usage, 'threshold' => $threshold]) }}

{{ __('emails.please_cleanup_your_disk_to_prevent') }}

{{ __('emails.you_can_change_the_threshold_in') }}
</x-emails.layout>
