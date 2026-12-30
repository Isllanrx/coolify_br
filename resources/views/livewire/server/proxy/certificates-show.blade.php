<div>
    <x-slot:title>
        {{ __('server.tls_certificates') }} | Coolify
    </x-slot>
    <livewire:server.navbar :server="$server" />
    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="proxy" activeSubMenu="certificates" />
        @if ($server->isFunctional() && $server->proxyType() === \App\Enums\ProxyTypes::TRAEFIK->value)
            <div class="w-full">
                <livewire:server.proxy.certificates :server="$server" />
            </div>
        @else
            <div class="application-settings-form w-full">
                <x-application.settings-section :title="__('server.tls_certificates_2')"
                    :helper="__('server.review_certificates_stored_by_traefik_for')">
                    <x-empty size="sm" :title="$server->isFunctional() ? __('server.traefik_required') : __('server.server_validation_required')"
                        :description="$server->isFunctional() ? __('server.tls_certificate_management_is_available_for') : __('server.validate_this_server_before_viewing_its')"
                        icon-name="servers" />
                </x-application.settings-section>
            </div>
        @endif
    </div>
</div>
