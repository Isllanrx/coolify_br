<x-emails.layout>

{{ __('emails.coolify_could_not_send_channel_notifications', ['channel' => $channel, 'failures' => $failures]) }}

{{ __('common.reason_reason', ['reason' => $reason]) }}

{{ __('emails.please_fix_the_settings_and_enable', ['channel' => $channel, 'url' => $url]) }}
</x-emails.layout>
