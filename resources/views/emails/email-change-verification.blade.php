<x-emails.layout>
{{ __('emails.you_have_requested_to_change_your', ['email' => $newEmail]) }}

{{ __('emails.please_use_the_following_verification_code') }}

{{ __('emails.verification_code_code', ['code' => $verificationCode]) }}

{{ __('emails.this_code_is_valid_for_minutes', ['minutes' => $expiryMinutes]) }}

{{ __('emails.if_you_did_not_request_this') }}
</x-emails.layout>