<x-emails.layout>
{{ __('emails.a_password_reset_has_been_requested') }}

{{ __('emails.click_here_url_to_reset_your', ['url' => $url]) }}

{{ __('emails.this_link_will_expire_in_count', ['count' => $count]) }}
</x-emails.layout>
