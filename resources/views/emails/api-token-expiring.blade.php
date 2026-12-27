<x-emails.layout>
{{ __('emails.your_coolify_api_token_name_expires', ['name' => $tokenName, 'date' => $expiresAt]) }}

{{ __('emails.rotate_this_token_before_it_expires') }}

{{ __('emails.manage_your_api_tokens_here_url', ['url' => $manageUrl]) }}
</x-emails.layout>
