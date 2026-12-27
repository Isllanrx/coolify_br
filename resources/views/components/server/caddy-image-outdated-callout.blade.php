@props(['image'])

@php use App\Models\Server; @endphp

<x-callout type="warning" :title="__('server.caddy_proxy_image_is_outdated')" {{ $attributes }}>
    The proxy configuration uses <span class="font-mono">{{ $image }}</span>.
    @if (Server::caddyDockerProxyImageVersion($image) < Server::MINIMUM_CURRENT_CADDY_PROXY_VERSION)
        {{ __('server.per_resource_traffic_analytics_and_current') }}
    @endif
    {{ __('server.slot_to_fix_this_change_the', ['slot' => $slot]) }}
    <span class="font-mono">{{ Server::RECOMMENDED_CADDY_PROXY_IMAGE }}</span>, then restart the proxy.
</x-callout>
