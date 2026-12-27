@if ($server->canBeReEnabled())
    <x-callout type="danger" :title="__('common.server_disabled')" class="mb-4">
        Coolify disabled this server because it was unreachable for more than 7 days. Coolify does not connect to it.
        Correct the connection settings, then click <strong>{{ __('common.validate_connection') }}</strong>. When the connection works,
        the server is enabled again.
    </x-callout>
@endif
