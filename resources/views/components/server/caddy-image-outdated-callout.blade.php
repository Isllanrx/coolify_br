@props(['image'])

@php use App\Models\Server; @endphp

<x-callout type="warning" :title="__('server.caddy_proxy_image_is_outdated')" {{ $attributes }}>
    {!! __('server.the_proxy_configuration_uses_image_per', [
        'image' => '<span class="font-mono">'.e($image).'</span>',
        'recommended' => '<span class="font-mono">'.e(Server::RECOMMENDED_CADDY_PROXY_IMAGE).'</span>',
    ]) !!}
</x-callout>
